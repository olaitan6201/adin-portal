<?php

namespace App\Services\Notifications;

use App\Mail\Admissions\ApplicationDeclinedMail;
use App\Mail\Admissions\ApplicationStartedMail;
use App\Mail\Admissions\ApplicationSubmittedMail;
use App\Mail\Admissions\DocumentRejectedMail;
use App\Mail\Admissions\ProvisionalOfferMail;
use App\Mail\Clearance\ClearanceApproved;
use App\Mail\Clearance\CourseAdviserAssignedToAdviserMail;
use App\Mail\Clearance\CourseAdviserAssignedToStudentMail;
use App\Mail\Clearance\GuarantorSubmittedToAdviserMail;
use App\Mail\Clearance\MatriculatedMail;
use App\Mail\Clearance\PaymentReceiptMail;
use App\Models\Application;
use App\Models\PaymentTransaction as Payment;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\Staff\StaffOnboardingMail;
use App\Mail\Student\CourseRegistrationConfirmedMail;
use App\Mail\Student\SchoolFeeReceiptMail;
use App\Models\StudentRecord as Student;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class PortalNotificationService
{
    public function __construct(
        protected AuditLogService $audit
    )
    {
    }

    public function notifyApplicationStarted(Application $application): void
    {
        $this->dispatch(
            $application->user?->email,
            new ApplicationStartedMail($application),
            "Sent application welcome email to {$application->user?->email} ({$application->application_number}).",
            $application
        );
    }

    public function notifyApplicationSubmitted(Application $application): void
    {
        $this->dispatch(
            $application->user?->email,
            new ApplicationSubmittedMail($application),
            "Sent application submission confirmation to {$application->user?->email} ({$application->application_number}).",
            $application
        );
    }

    public function notifyDocumentRejected(Application $application, string $documentName, string $reason): void
    {
        $this->dispatch(
            $application->user?->email,
            new DocumentRejectedMail($application, $documentName, $reason),
            "Sent document query alert ({$documentName}) to {$application->user?->email} ({$application->application_number}).",
            $application
        );
    }

    public function notifyProvisionalOffer(Application $application): void
    {
        $this->dispatch(
            $application->user?->email,
            new ProvisionalOfferMail($application),
            "Sent Provisional Admission Offer email to {$application->user?->email} ({$application->application_number}).",
            $application
        );
    }

    public function notifyApplicationDeclined(Application $application, ?string $reason = null): void
    {
        $this->dispatch(
            $application->user?->email,
            new ApplicationDeclinedMail($application, $reason),
            "Sent admission decline notice to {$application->user?->email} ({$application->application_number}).",
            $application
        );
    }

    public function notifyPaymentReceipt(Application $application, Payment $payment, string $paymentLabel): void
    {
        $this->dispatch(
            $application->user?->email,
            new PaymentReceiptMail($application, $payment, $paymentLabel),
            "Sent {$paymentLabel} receipt ({$payment->reference}) to {$application->user?->email}.",
            $application
        );
    }

    public function notifyCourseAdviserAssigned(
        Application $application,
        User        $adviser,
        array       $whatsappNumbers = [],
        bool        $notifyAdviser = true
    ): void
    {
        if ($notifyAdviser) {
            $this->dispatch(
                $adviser->email,
                new CourseAdviserAssignedToAdviserMail($application, $adviser),
                "Notified Course Adviser {$adviser->name} ({$adviser->email}) of assignment for {$application->application_number}.",
                $application
            );
        }

        $this->dispatch(
            $application->user?->email,
            new CourseAdviserAssignedToStudentMail($application, $adviser, $whatsappNumbers),
            "Sent Course Adviser & WhatsApp KYC details to {$application->user?->email} ({$application->application_number}).",
            $application
        );
    }

    public function notifyAdviserGuarantorSubmitted(Application $application, User $adviser): void
    {
        $this->dispatch(
            $adviser->email,
            new GuarantorSubmittedToAdviserMail($application, $adviser),
            "Notified Course Adviser {$adviser->name} that {$application->application_number} is ready for Video KYC.",
            $application
        );
    }

    public function notifyClearanceApproved(Application $application): void
    {
        $this->dispatch(
            $application->user?->email,
            new ClearanceApproved($application),
            "Sent Clearance Approval to {$application->user?->email}.",
            $application
        );
    }

    public function notifyMatriculation(Application $application, string $matricNumber): void
    {
        $this->dispatch(
            $application->user?->email,
            new MatriculatedMail($application, $matricNumber),
            "Sent Matriculation Number ({$matricNumber}) to {$application->user?->email}.",
            $application
        );
    }

    private function dispatch(?string $recipientEmail, Mailable $mailable, string $auditDescription, Model $auditable): void
    {
        if (empty($recipientEmail)) {
            return;
        }

        try {
            Mail::to($recipientEmail)->queue($mailable);

            $this->audit->record(
                module: 'notifications',
                action: 'email.queued',
                description: $auditDescription,
                auditable: $auditable,
                newValues: ['recipient' => $recipientEmail, 'mailable' => class_basename($mailable)]
            );
        } catch (Throwable $e) {
            Log::error('Failed to queue E-Portal email notification', [
                'recipient' => $recipientEmail,
                'mailable' => get_class($mailable),
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function notifySchoolFeeReceipt(
        Student $student,
        Payment $payment,
        string  $sessionName,
        ?string $semesterName = null
    ): void
    {
        $this->dispatch(
            $student->user?->email,
            new SchoolFeeReceiptMail($student, $payment, $sessionName, $semesterName),
            "Sent School Fees receipt ({$payment->reference}) to {$student->user?->email} ({$student->matric_number}).",
            $student
        );
    }

    public function notifyCourseRegistrationConfirmed(
        Student   $student,
        string    $sessionName,
        string    $semesterName,
        array     $courses,
        int|float $totalUnits
    ): void
    {
        $this->dispatch(
            $student->user?->email,
            new CourseRegistrationConfirmedMail($student, $sessionName, $semesterName, $courses, $totalUnits),
            "Sent Course Registration confirmation ({$sessionName} - {$semesterName}, {$totalUnits} units) to {$student->user?->email}.",
            $student
        );
    }

    public function notifyStaffOnboarded(
        User    $staff,
        string  $roleLabel,
        ?string $temporaryPassword = null,
        ?string $departmentName = null
    ): void
    {
        $this->dispatch(
            $staff->email,
            new StaffOnboardingMail($staff, $roleLabel, $temporaryPassword, $departmentName),
            "Sent Staff Onboarding email ({$roleLabel}) to {$staff->email}.",
            $staff
        );
    }
}
