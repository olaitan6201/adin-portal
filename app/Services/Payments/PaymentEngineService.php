<?php

namespace App\Services\Payments;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentPlan;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\FeeSchedule;
use App\Models\PaymentTransaction as Payment;
use App\Models\StudentRecord;
use App\Repositories\FeeRepository;
use App\Repositories\PaymentRepository;
use App\Services\Notifications\PortalNotificationService;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use App\Services\Payments\Drivers\PaystackDriver;
use App\Services\Payments\Drivers\RemitaDriver;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentEngineService
{
    public function __construct(
        protected PaymentRepository         $payments,
        protected FeeRepository             $fees,
        protected PaystackDriver            $paystackDriver,
        protected RemitaDriver              $remitaDriver,
        protected PortalNotificationService $notifications,
    )
    {
    }

    public function driver(PaymentGateway $gateway): PaymentGatewayInterface
    {
        return match ($gateway) {
            PaymentGateway::PAYSTACK => $this->paystackDriver,
            PaymentGateway::REMITA => $this->remitaDriver,
        };
    }

    public function initiatePayment(
        Application    $application,
        PaymentType    $type,
        PaymentGateway $gateway,
        PaymentPlan    $plan = PaymentPlan::FULL_100
    ): array
    {
        $this->guardPaymentEligibility($application, $type);

        $programmeId = $application->approved_programme_id ?? $application->first_choice_programme_id;
        $schedule = $this->fees->findActiveFee($application->academic_session_id, $type, $programmeId, $plan);

        if (!$schedule) {
            throw new DomainException("No active fee schedule configured for {$type->label()} ({$plan->label()}).");
        }

        $reference = 'AOU-PAY-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));
        $callbackUrl = route('payments.callback', ['gateway' => $gateway->value, 'reference' => $reference]);

        $attributes = [
            'application_id' => $application->id,
            'user_id' => $application->user_id,
            'reference' => $reference,
            'gateway' => $gateway,
            'fee_schedule_id' => $schedule->id,
            'payment_type' => $type,
            'payment_plan' => $plan,
            'amount' => $schedule->amount,
            'status' => PaymentStatus::PENDING,
        ];

        $draftPayment = new Payment($attributes);
        $draftPayment->setRelation('application', $application);
        $draftPayment->setRelation('user', $application->user);

        $initResult = $this->driver($gateway)->initialize($draftPayment, $callbackUrl);

        // Only persist if both gateway_reference and authorization_url are present
        if (empty($initResult['gateway_reference']) || empty($initResult['authorization_url'])) {
            throw new DomainException("Payment gateway ({$gateway->label()}) did not return a valid checkout session. Please try again.");
        }

        $payment = $this->payments->create([
            ...$attributes,
            'gateway_reference' => $initResult['gateway_reference'],
            'gateway_payload' => [
                ...((array)($initResult['raw'] ?? [])),
                'authorization_url' => $initResult['authorization_url'],
            ],
        ]);

        return [
            'payment' => $payment,
            'checkout_url' => $initResult['authorization_url'],
        ];
    }

    /**
     * Resolves a pending/failed payment by:
     * 1. Checking live gateway status first (settles missed callbacks/webhooks).
     * 2. Reusing any stored checkout URL for pending transactions.
     * 3. Re-initializing a fresh gateway session when needed.
     */
    public function resolveRetryCheckoutUrl(Payment $payment): array
    {
        if ($payment->status === PaymentStatus::SUCCESS) {
            return [
                'settled' => true,
                'payment' => $payment,
                'url' => null,
            ];
        }

        $lookupRef = $payment->gateway === PaymentGateway::REMITA
            ? ($payment->gateway_reference ?? $payment->reference)
            : $payment->reference;

        try {
            $verified = $this->verifyAndProcess($lookupRef);

            if ($verified->status === PaymentStatus::SUCCESS) {
                return [
                    'settled' => true,
                    'payment' => $verified,
                    'url' => null,
                ];
            }
        } catch (\Throwable) {
            // Fall through to checkout URL regeneration
        }

        $savedUrl = data_get($payment->gateway_payload, 'authorization_url');
        if ($payment->status === PaymentStatus::PENDING && filled($savedUrl)) {
            return [
                'settled' => false,
                'payment' => $payment,
                'url' => $savedUrl,
            ];
        }

        // Student balance payment retry (when student already has a StudentRecord)
        $studentRecord = StudentRecord::where('user_id', $payment->user_id)->first();
        if ($payment->payment_type === PaymentType::SCHOOL_FEES && $studentRecord && $studentRecord->total_tuition_paid > 0) {
            $fresh = $this->initiateStudentBalancePayment($studentRecord, $payment->gateway);

            return [
                'settled' => false,
                'payment' => $fresh['payment'],
                'url' => $fresh['checkout_url'],
            ];
        }

        if (!$payment->application) {
            throw new DomainException('Unable to locate the linked application for this transaction.');
        }

        $fresh = $this->initiatePayment(
            application: $payment->application,
            type: $payment->payment_type,
            gateway: $payment->gateway,
            plan: $payment->payment_plan ?? PaymentPlan::FULL_100,
        );

        return [
            'settled' => false,
            'payment' => $fresh['payment'],
            'url' => $fresh['checkout_url'],
        ];
    }

    public function verifyAndProcess(string $referenceOrRrr): Payment
    {
        $payment = $this->payments->findByReference($referenceOrRrr)
            ?? $this->payments->findByGatewayReference($referenceOrRrr);

        if (!$payment) {
            throw new DomainException('Payment record not found.');
        }

        if ($payment->status === PaymentStatus::SUCCESS) {
            return $payment;
        }

        $lookupRef = $payment->gateway === PaymentGateway::REMITA
            ? ($payment->gateway_reference ?? $payment->reference)
            : $payment->reference;

        $verification = $this->driver($payment->gateway)->verify($lookupRef);

        if (!$verification['verified']) {
            $this->payments->update($payment, [
                'gateway_payload' => array_merge(
                    (array)($payment->gateway_payload ?? []),
                    (array)($verification['raw'] ?? [])
                ),
            ]);

            return $payment->fresh();
        }

        return DB::transaction(function () use ($payment, $verification) {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::SUCCESS) {
                return $lockedPayment;
            }

            $receiptNumber = 'RCP-' . now()->format('Y') . '-' . str_pad((string)$lockedPayment->id, 6, '0', STR_PAD_LEFT);

            $lockedPayment->update([
                'status' => PaymentStatus::SUCCESS,
                'gateway_reference' => $verification['gateway_reference'] ?? $lockedPayment->gateway_reference,
                'channel' => $verification['channel'],
                'receipt_number' => $receiptNumber,
                'paid_at' => now(),
                'gateway_payload' => $verification['raw'],
            ]);

            $this->advanceApplicationState($lockedPayment->application, $lockedPayment);

            DB::afterCommit(function () use ($lockedPayment) {
                $lockedPayment->loadMissing([
                    'application.academicSession',
                    'application.user.student.programme',
                    'academicSession',
                ]);

                match ($lockedPayment->payment_type) {
                    PaymentType::APPLICATION_FEE => $this->notifications->notifyPaymentReceipt(
                        $lockedPayment->application,
                        $lockedPayment,
                        'Application Screening Fee'
                    ),

                    PaymentType::ACCEPTANCE_FEE => $this->notifications->notifyPaymentReceipt(
                        $lockedPayment->application,
                        $lockedPayment,
                        'Admission Acceptance Fee'
                    ),

                    PaymentType::SCHOOL_FEES => $this->sendSchoolFeeNotification($lockedPayment),
                };
            });

            return $lockedPayment->fresh();
        });
    }

    private function sendSchoolFeeNotification(Payment $payment): void
    {
        $student = $payment->application?->user?->student;
        $sessionName = $payment->academicSession?->name
            ?? $payment->application?->academicSession?->name
            ?? 'Current Session';

        if ($student) {
            $this->notifications->notifySchoolFeeReceipt(
                $student,
                $payment,
                $sessionName,
                $payment->semester?->name ?? null
            );
            return;
        }

        // Fallback if the student record hasn't been matriculated/created yet
        $this->notifications->notifyPaymentReceipt($payment->application, $payment, 'School Fees');
    }

    protected function guardPaymentEligibility(Application $application, PaymentType $type): void
    {
        if ($type !== PaymentType::SCHOOL_FEES && $this->payments->hasSuccessfulPayment($application->id, $type)) {
            throw new DomainException("{$type->label()} has already been paid.");
        }

        match ($type) {
            PaymentType::APPLICATION_FEE => $application->isEditable()
                ?: throw new DomainException('Application is already submitted.'),
            PaymentType::ACCEPTANCE_FEE => $application->status === ApplicationStatus::OFFERED
                ?: throw new DomainException('Acceptance fee is only available after receiving an admission offer.'),
            PaymentType::SCHOOL_FEES => in_array($application->status, [ApplicationStatus::CLEARED, ApplicationStatus::ENROLLED], true)
                ?: throw new DomainException('Clearance must be approved before paying school fees.'),
        };
    }

    protected function advanceApplicationState(Application $application, Payment $payment): void
    {
        match ($payment->payment_type) {
            // Keep status editable (DRAFT) after Application Fee payment so the applicant
            // can complete Tabs 2-4 (Programmes, Qualifications, Documents) before final submission.
            PaymentType::APPLICATION_FEE => $application->update([
                'rejection_reason' => null,
            ]),

            PaymentType::ACCEPTANCE_FEE => tap($application)->update([
                'status' => ApplicationStatus::ACCEPTED,
                'accepted_at' => now(),
            ])->clearance()->firstOrCreate([], [
                'guarantor_signed' => false,
                'attestation_signed' => false,
                'video_kyc_completed' => false,
            ]),

            PaymentType::SCHOOL_FEES => $this->completeStudentEnrollment($application, $payment),
        };
    }

    protected function completeStudentEnrollment(Application $application, Payment $payment): void
    {
        $application->update(['status' => ApplicationStatus::ENROLLED]);

        $studentRecord = $application->studentRecord()->first();

        if (!$studentRecord) {
            $programme = $application->approvedProgramme ?? $application->firstChoiceProgramme;
            $session = $application->session;

            // Generate official matriculation number: ADIN/26/CSC/0001
            $prefix = config('university.short_name') . '/' . $session->short_year . '/' . $programme->code . '/';
            $count = StudentRecord::where('matric_number', 'like', $prefix . '%')->lockForUpdate()->count() + 1;
            $matric = $prefix . str_pad((string)$count, 4, '0', STR_PAD_LEFT);

            $fullTuitionSchedule = FeeSchedule::where('academic_session_id', $application->academic_session_id)
                ->where('payment_type', PaymentType::SCHOOL_FEES)
                ->where(function ($q) use ($programme) {
                    $q->where('programme_id', $programme->id)->orWhereNull('programme_id');
                })
                ->where('is_active', true)
                ->orderByRaw('programme_id IS NULL ASC')
                ->first();

            $totalTuitionBilled = (float)($fullTuitionSchedule?->amount ?? $payment->amount);

            $studentRecord = StudentRecord::create([
                'user_id' => $application->user_id,
                'application_id' => $application->id,
                'programme_id' => $programme->id,
                'cohort_id' => $application->cohort_id,
                'entry_session_id' => $application->academic_session_id,
                'matric_number' => $matric,
                'current_level' => $application->approved_level ?? ($application->entry_mode === 'Direct Entry' ? 200 : 100),
                'academic_status' => 'active',
                'total_tuition_billed' => $totalTuitionBilled,
                'total_tuition_paid' => 0,
            ]);

            // Promote user role to student so next login routes to Student Portal
            $application->user()->update(['role' => UserRole::STUDENT]);

            $this->notifications->notifyMatriculation($application, $matric);
        }

        $studentRecord->increment('total_tuition_paid', (float)$payment->amount);
    }

    public function initiateStudentBalancePayment(
        StudentRecord  $student,
        PaymentGateway $gateway
    ): array
    {
        $balance = round(max(0, (float)$student->total_tuition_billed - (float)$student->total_tuition_paid), 2);

        if ($balance <= 0) {
            throw new DomainException('You have no outstanding tuition balance.');
        }

        $schedule = $this->fees->findActiveFee(
            $student->entry_session_id,
            PaymentType::SCHOOL_FEES,
            $student->programme_id,
            PaymentPlan::FULL_100
        );

        $reference = 'ADIN-PAY-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));

        $payment = $this->payments->create([
            'application_id' => $student->application_id,
            'user_id' => $student->user_id,
            'reference' => $reference,
            'gateway' => $gateway,
            'fee_schedule_id' => $schedule?->id,
            'payment_type' => PaymentType::SCHOOL_FEES,
            'payment_plan' => PaymentPlan::INSTALLMENT_50,
            'amount' => $balance,
            'status' => PaymentStatus::PENDING,
        ]);

        $callbackUrl = route('payments.callback', ['gateway' => $gateway->value, 'reference' => $reference]);
        $initResult = $this->driver($gateway)->initialize($payment, $callbackUrl);

        $this->payments->update($payment, [
            'gateway_reference' => $initResult['gateway_reference'] ?? null,
            'gateway_payload' => [
                ...((array)($initResult['raw'] ?? [])),
                'authorization_url' => $initResult['authorization_url'] ?? null,
            ],
        ]);

        return [
            'payment' => $payment->fresh(),
            'checkout_url' => $initResult['authorization_url'] ?? null,
        ];
    }
}
