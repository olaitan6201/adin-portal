<?php

namespace App\Services\Admissions;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Application;
use App\Repositories\ApplicationRepository;
use App\Repositories\FeeRepository;

class ApplicantDashboardService
{
    public function __construct(
        protected ApplicationRepository $applications,
        protected FeeRepository         $fees,
    )
    {
    }

    public function getDashboardData(int $userId): array
    {
        $application = $this->applications->findActiveByUserId($userId);

        $applicationFee = $application
            ? $this->fees->findActiveFee($application->academic_session_id, PaymentType::APPLICATION_FEE, $application->first_choice_programme_id)
            : null;

        return [
            'application' => $application,
            'steps' => $this->buildStepper($application),
            'applicationFee' => $applicationFee,
            'screeningDocuments' => $this->getScreeningDocuments($application),
        ];
    }

    protected function buildStepper(?Application $application): array
    {
        $status = $application?->status ?? ApplicationStatus::DRAFT;

        $order = [
            ApplicationStatus::DRAFT->value => 1,
            ApplicationStatus::REJECTED->value => 1,
            ApplicationStatus::SUBMITTED->value => 2,
            ApplicationStatus::VERIFIED->value => 3,
            ApplicationStatus::OFFERED->value => 4,
            ApplicationStatus::ACCEPTED->value => 5,
            ApplicationStatus::CLEARED->value => 6,
            ApplicationStatus::ENROLLED->value => 7,
        ];

        $currentStep = $order[$status->value] ?? 1;

        return [
            ['step' => 1, 'title' => 'Application & Fee', 'done' => $currentStep > 1, 'active' => $currentStep === 1],
            ['step' => 2, 'title' => 'Verification', 'done' => $currentStep > 2, 'active' => $currentStep === 2],
            ['step' => 3, 'title' => 'Admission Offer', 'done' => $currentStep > 4, 'active' => in_array($currentStep, [3, 4], true)],
            ['step' => 4, 'title' => 'Acceptance Fee', 'done' => $currentStep > 5, 'active' => $currentStep === 5],
            ['step' => 5, 'title' => 'Clearance & KYC', 'done' => $currentStep > 6, 'active' => $currentStep === 6],
            ['step' => 6, 'title' => 'School Fees', 'done' => $currentStep >= 7, 'active' => false],
            ['step' => 7, 'title' => 'Enrolled', 'done' => $currentStep >= 7, 'active' => $currentStep === 7],
        ];
    }

    public function getScreeningDocuments(Application $application): array
    {
        $application->loadMissing(['payments', 'documents']);

        $appFeePayment = $application->payments
            ->where('payment_type', PaymentType::APPLICATION_FEE)
            ->where('status', PaymentStatus::SUCCESS)
            ->first();

        $acceptancePayment = $application->payments
            ->where('payment_type', PaymentType::ACCEPTANCE_FEE)
            ->where('status', PaymentStatus::SUCCESS)
            ->first();


        $canPrintBiodata = $application->status !== ApplicationStatus::DRAFT;


        $canPrintAdmissionLetter = in_array($application->status, [
                ApplicationStatus::OFFERED,
                ApplicationStatus::ACCEPTED,
                ApplicationStatus::CLEARED,
                ApplicationStatus::ENROLLED,
            ], true) || filled($application->approved_programme_id);

        return [
            [
                'title' => 'Applicant Biodata & Screening Form',
                'subtitle' => 'Submitted personal, O-Level & academic profile',
                'available' => $canPrintBiodata,
                'url' => $canPrintBiodata ? route('student.print.biodata', $application) : null,
                'badge' => $canPrintBiodata ? 'Ready' : 'Submit Application First',
            ],
            [
                'title' => 'Application Fee Receipt',
                'subtitle' => $appFeePayment ? "Receipt #{$appFeePayment->receipt_number}" : 'Awaiting payment',
                'available' => (bool)$appFeePayment,
                'url' => $appFeePayment ? route('payments.receipt', $appFeePayment) : null,
                'badge' => $appFeePayment ? 'Paid' : 'Unpaid',
            ],
            [
                'title' => 'Provisional Admission Letter',
                'subtitle' => 'Official offer of admission for physical verification',
                'available' => $canPrintAdmissionLetter,
                'url' => $canPrintAdmissionLetter ? route('student.print.admission-letter', $application) : null,
                'badge' => $canPrintAdmissionLetter ? 'Ready' : 'Pending Offer',
            ],
            [
                'title' => 'Acceptance Fee Receipt',
                'subtitle' => $acceptancePayment ? "Receipt #{$acceptancePayment->receipt_number}" : 'Awaiting acceptance payment',
                'available' => (bool)$acceptancePayment,
                'url' => $acceptancePayment ? route('payments.receipt', $acceptancePayment) : null,
                'badge' => $acceptancePayment ? 'Paid' : 'Unpaid',
            ],
        ];
    }
}
