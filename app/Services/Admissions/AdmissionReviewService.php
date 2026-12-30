<?php

namespace App\Services\Admissions;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use App\Repositories\AcademicRepository;
use App\Repositories\ApplicationRepository;
use App\Repositories\FeeRepository;
use App\Services\Notifications\PortalNotificationService;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdmissionReviewService
{
    public function __construct(
        protected ApplicationRepository     $applications,
        protected AcademicRepository        $academics,
        protected FeeRepository             $fees,
        protected PortalNotificationService $notifications,
    )
    {
    }

    public function getWorkbenchData(
        User    $staff,
        ?string $statusFilter,
        ?string $search,
        ?int    $programmeId,
        string  $bucket = 'pool'
    ): array
    {
        $status = $statusFilter ? ApplicationStatus::tryFrom($statusFilter) : null;

        if ($bucket === 'all_assigned' && $staff->role !== UserRole::SUPER_ADMIN) {
            $bucket = 'pool';
        }

        return [
            'applications' => $this->applications->paginateForPoolWorkbench(
                $staff,
                $bucket,
                $status,
                $search,
                $programmeId
            ),
            'bucketCounts' => $this->applications->getPoolBucketCounts($staff),
            'counts' => $this->applications->getStatusCountsForBucket($staff, $bucket),
            'programmes' => $this->academics->getOpenProgrammes(),
            'activeBucket' => $bucket,
            'isSuperAdmin' => $staff->role === UserRole::SUPER_ADMIN,
        ];
    }

    public function getApplicationDetails(int $applicationId): Application
    {
        return $this->applications->findWithFullDetails($applicationId);
    }

    public function reviewDocument(ApplicationDocument $document, User $reviewer, string $decision, ?string $note = null): void
    {
        $this->ensureCanActOnApplication($document->application, $reviewer);

        if (!in_array($decision, ['verified', 'rejected'], true)) {
            throw new DomainException('Invalid document review decision.');
        }

        if ($decision === 'rejected' && blank($note)) {
            throw new DomainException('Please provide a reason when rejecting a document.');
        }

        $document->update([
            'status' => $decision,
            'rejection_note' => $decision === 'rejected' ? $note : null,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);


        if ($decision === 'rejected') {
            $this->notifications->notifyDocumentRejected($document->application, $document->document_type, $note);
        }

    }

    public function verifyApplication(Application $application, User $reviewer): void
    {
        $this->ensureCanActOnApplication($application, $reviewer);

        if ($application->status !== ApplicationStatus::SUBMITTED) {
            throw new DomainException('Only submitted applications can be verified.');
        }

        if (!$application->hasPaid(PaymentType::APPLICATION_FEE)) {
            throw new DomainException('Cannot verify an application without a confirmed Application Fee payment.');
        }

        $hasRejectedDocs = $application->documents()->where('status', 'rejected')->exists();
        if ($hasRejectedDocs) {
            throw new DomainException('One or more documents are marked rejected. Return the application to the candidate instead.');
        }

        DB::transaction(function () use ($application, $reviewer) {
            $application->documents()
                ->where('status', 'uploaded')
                ->update([
                    'status' => 'verified',
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                ]);

            $this->applications->update($application, [
                'status' => ApplicationStatus::VERIFIED,
                'verified_by' => $reviewer->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);
        });
    }

    public function returnApplication(Application $application, User $reviewer, string $reason): void
    {
        $this->ensureCanActOnApplication($application, $reviewer);

        if (blank($reason)) {
            throw new DomainException('Please enter a clear reason so the applicant knows what to fix.');
        }

        if (!in_array($application->status, [ApplicationStatus::SUBMITTED, ApplicationStatus::VERIFIED], true)) {
            throw new DomainException('This application cannot be returned at its current stage.');
        }

        $this->applications->update($application, [
            'status' => ApplicationStatus::REJECTED,
            'rejection_reason' => trim($reason),
            'verified_by' => $reviewer->id,
            'verified_at' => now(),
        ]);

        $this->notifications->notifyApplicationDeclined($application, $reason);
    }

    public function issueAdmissionOffer(
        Application $application,
        User        $issuer,
        int         $approvedProgrammeId,
        int         $approvedLevel,
        int         $approvedCohortId
    ): void
    {
        $this->ensureCanActOnApplication($application, $issuer);

        if (!in_array($application->status, [ApplicationStatus::VERIFIED, ApplicationStatus::SUBMITTED], true)) {
            throw new DomainException('Application must be verified before issuing an admission offer.');
        }

        if ($application->status === ApplicationStatus::SUBMITTED) {
            $this->verifyApplication($application, $issuer);
            $application->refresh();
        }

        $level = $approvedLevel ?: ($application->entry_mode === 'Direct Entry' ? 200 : 100);

        $this->applications->update($application, [
            'status' => ApplicationStatus::OFFERED,
            'approved_programme_id' => $approvedProgrammeId,
            'approved_level' => $level,
            'cohort_id' => $approvedCohortId,
            'offered_by' => $issuer->id,
            'offered_at' => now(),
        ]);

        $this->notifications->notifyProvisionalOffer($application);
    }

    public function getApplicantOfferContext(int $userId): array
    {
        $application = $this->applications->findActiveByUserId($userId);

        if (!$application) {
            throw new DomainException('Application not found.');
        }

        $allowedStatuses = [
            ApplicationStatus::OFFERED,
            ApplicationStatus::ACCEPTED,
            ApplicationStatus::CLEARED,
            ApplicationStatus::ENROLLED,
        ];

        if (!in_array($application->status, $allowedStatuses, true)) {
            throw new DomainException('No admission offer has been issued for this application yet.');
        }

        $programmeId = $application->approved_programme_id ?? $application->first_choice_programme_id;
        $acceptanceFee = $this->fees->findActiveFee($application->academic_session_id, PaymentType::ACCEPTANCE_FEE, $programmeId);

        return [
            'application' => $application,
            'acceptanceFee' => $acceptanceFee,
        ];
    }

    public function claimApplication(Application $application, User $actor): Application
    {
        return DB::transaction(function () use ($application, $actor) {
            $fresh = Application::findOrFail($application->id);

            if ($fresh->assigned_adviser_id === $actor->id) {
                return $this->getApplicationDetails($fresh->id);
            }

            if ($fresh->assigned_adviser_id !== null) {
                $ownerName = $fresh->assignedAdviser?->name ?? 'another officer';
                throw new DomainException("This application is already claimed and locked to {$ownerName}.");
            }

            if (!$this->applications->atomicClaim($fresh->id, $actor->id)) {
                throw new DomainException('This application was just claimed by another officer.');
            }

            $this->applications->logAssignment(
                applicationId: $fresh->id,
                fromAdviserId: null,
                toAdviserId: $actor->id,
                assignedById: $actor->id,
                action: 'claimed'
            );

            $details = $this->getApplicationDetails($fresh->id);

            DB::afterCommit(function () use ($details, $actor) {
                $this->notifications->notifyCourseAdviserAssigned(
                    application: $details,
                    adviser: $actor,
                    whatsappNumbers: $actor->whatsapp_numbers ?? [],
                    notifyAdviser: false
                );
            });

            return $details;
        });
    }

    public function ensureCanActOnApplication(Application $application, User $actor): void
    {
        $fresh = Application::with('assignedAdviser')->findOrFail($application->id);

        if ($fresh->assigned_adviser_id === null) {
            $this->claimApplication($fresh, $actor);
            $application->refresh();

            return;
        }

        if ($fresh->assigned_adviser_id !== $actor->id) {
            $ownerName = $fresh->assignedAdviser?->name ?? 'another officer';

            if ($actor->role === UserRole::SUPER_ADMIN) {
                throw new DomainException("This file is currently locked to {$ownerName}. Reassign it to yourself first before taking action.");
            }

            throw new DomainException("This application is locked to {$ownerName}.");
        }
    }

    /**
     * Super Admin administrative reassignment (can target another Registry user or the Super Admin themselves).
     */
    public function reassignApplication(
        Application $application,
        User        $superAdmin,
        int         $targetAdviserId,
        ?string     $reason = null
    ): Application
    {
        if ($superAdmin->role !== UserRole::SUPER_ADMIN) {
            throw new DomainException('Only a Super Admin can reassign locked applications.');
        }

        $targetUser = User::whereIn('role', [UserRole::REGISTRY, UserRole::SUPER_ADMIN])
            ->where('is_active', true)
            ->findOrFail($targetAdviserId);

        return DB::transaction(function () use ($application, $superAdmin, $targetUser, $reason) {
            $locked = Application::where('id', $application->id)->lockForUpdate()->firstOrFail();
            $previousAdviserId = $locked->assigned_adviser_id;

            if ($previousAdviserId === $targetUser->id) {
                throw new DomainException("This application is already assigned to {$targetUser->name}.");
            }

            $this->applications->update($locked, [
                'assigned_adviser_id' => $targetUser->id,
                'assigned_at' => now(),
            ]);

            $this->applications->logAssignment(
                applicationId: $locked->id,
                fromAdviserId: $previousAdviserId,
                toAdviserId: $targetUser->id,
                assignedById: $superAdmin->id,
                action: 'reassigned',
                reason: filled($reason) ? trim($reason) : null
            );

            return $this->getApplicationDetails($locked->id);
        });
    }

    public function getAssignableReviewers(): Collection
    {
        return $this->applications->getAssignableReviewers();
    }
}
