<?php

namespace App\Services\Admissions;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ClearanceRecord;
use App\Models\User;
use App\Repositories\ApplicationRepository;
use App\Services\Notifications\PortalNotificationService;
use DomainException;
use Illuminate\Support\Facades\DB;

class ClearanceService
{
    public function __construct(
        protected ApplicationRepository     $applications,
        protected AdmissionReviewService    $reviewService,
        protected PortalNotificationService $notifications,
    )
    {
    }

    public function getApplicantClearanceContext(int $userId): array
    {
        $application = $this->applications->findActiveByUserId($userId);

        if (!$application) {
            throw new DomainException('Application not found.');
        }

        $allowedStatuses = [
            ApplicationStatus::ACCEPTED,
            ApplicationStatus::CLEARED,
            ApplicationStatus::ENROLLED,
        ];

        if (!in_array($application->status, $allowedStatuses, true)) {
            throw new DomainException('Clearance is only available after accepting your admission offer and paying the Acceptance Fee.');
        }

        $clearance = $application->clearance()->firstOrCreate([], [
            'guarantor_signed' => false,
            'attestation_signed' => false,
            'video_kyc_completed' => false,
        ]);

        return [
            'application' => $application,
            'clearance' => $clearance,
        ];
    }

    public function submitGuarantor(Application $application, string $guarantorName, string $guarantorPhone): ClearanceRecord
    {
        $this->ensureClearanceEditable($application);

        $clearance = $application->clearance()->firstOrCreate();
        $clearance->update([
            'guarantor_name' => trim($guarantorName),
            'guarantor_phone' => trim($guarantorPhone),
            'guarantor_signed' => true,
        ]);
         
        $this->notifications->notifyAdviserGuarantorSubmitted($application, $application->assignedAdviser);

        return $clearance->refresh();
    }

    public function signAttestation(Application $application): ClearanceRecord
    {
        $this->ensureClearanceEditable($application);

        $clearance = $application->clearance()->firstOrCreate();
        $clearance->update([
            'attestation_signed' => true,
        ]);

        return $clearance->refresh();
    }

    /**
     * Staff marks Video KYC as verified with optional notes.
     */
    public function verifyVideoKyc(Application $application, User $staff, ?string $notes = null): ClearanceRecord
    {
        $this->reviewService->ensureCanActOnApplication($application, $staff);

        if ($application->status !== ApplicationStatus::ACCEPTED) {
            throw new DomainException('Video KYC can only be updated while the application is in Accepted/Clearance stage.');
        }

        $clearance = $application->clearance()->firstOrCreate();
        $clearance->update([
            'video_kyc_completed' => true,
            'kyc_verified_by' => $staff->id,
            'kyc_verified_at' => now(),
            'kyc_notes' => filled($notes) ? trim($notes) : $clearance->kyc_notes,
        ]);

        return $clearance->refresh();
    }

    /**
     * Staff grants final clearance (ACCEPTED -> CLEARED).
     */
    public function approveFinalClearance(Application $application, User $staff, ?string $notes = null): void
    {
        $this->reviewService->ensureCanActOnApplication($application, $staff);

        if ($application->status !== ApplicationStatus::ACCEPTED) {
            throw new DomainException('Only applications with Accepted status can be cleared.');
        }

        $clearance = $application->clearance;

        if (!$clearance || !$clearance->guarantor_signed || !$clearance->attestation_signed) {
            throw new DomainException('Applicant must complete both the Guarantor Form and Attestation before clearance.');
        }

        if (!$clearance->video_kyc_completed) {
            throw new DomainException('Please mark Video KYC as verified before granting final clearance.');
        }

        DB::transaction(function () use ($application, $clearance, $staff, $notes) {
            $clearance->update([
                'kyc_notes' => filled($notes) ? trim($notes) : $clearance->kyc_notes,
                'cleared_by' => $staff->id,
                'cleared_at' => now(),
            ]);

            $this->applications->update($application, [
                'status' => ApplicationStatus::CLEARED,
                'cleared_at' => now(),
            ]);
        });

        $this->notifications->notifyClearanceApproved($application);
    }

    protected function ensureClearanceEditable(Application $application): void
    {
        if ($application->status !== ApplicationStatus::ACCEPTED) {
            throw new DomainException('Clearance details are locked and can no longer be edited.');
        }
    }
}
