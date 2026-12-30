<?php

namespace App\Livewire\Staff;

use App\Enums\MessageAlertEnum;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Cohort;
use App\Models\Level;
use App\Repositories\AcademicRepository;
use App\Services\Admissions\AdmissionReviewService;
use App\Services\Admissions\ClearanceService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.staff')]
#[Title('Review Application')]
class ApplicationShow extends Component
{
    public Application $application;

    public string $rejectionReason = '';
    public ?int $approvedProgrammeId = null;
    public ?int $approvedLevel = null;
    public ?int $approvedCohortId = null;
    public array $docRejectionNotes = [];
    public string $kycNotes = '';
    public ?int $reassignAdviserId = null;
    public string $reassignReason = '';

    public function mount(Application $application, AdmissionReviewService $reviewService): void
    {
        $this->application = $reviewService->getApplicationDetails($application->id);
        $user = Auth::user();

        if (
            $this->application->assigned_adviser_id !== null
            && $this->application->assigned_adviser_id !== $user->id
            && $user->role !== UserRole::SUPER_ADMIN
        ) {
            abort(403, 'This application is currently locked to another admissions officer.');
        }

        $this->approvedProgrammeId = $this->application->approved_programme_id
            ?? $this->application->first_choice_programme_id;

        // Preselect existing approved level, or resolve default from DB based on entry_mode
        $defaultLevelCode = $this->application->entry_mode === 'Direct Entry' ? 200 : 100;
        $this->approvedLevel = $this->application->approved_level
            ?? Level::where('code', $defaultLevelCode)->value('code')
            ?? Level::orderBy('id')->value('code');

        // Preselect existing cohort from application or current active cohort
        $this->approvedCohortId = $this->application->cohort_id
            ?? Cohort::where('is_active', true)->value('id')
            ?? Cohort::latest('id')->value('id');

        $this->kycNotes = (string)($this->application->clearance?->kyc_notes ?? '');
        $this->reassignAdviserId = $this->application->assigned_adviser_id;
    }

    public function claimFile(AdmissionReviewService $reviewService): void
    {
        try {
            $this->application = $reviewService->claimApplication($this->application, Auth::user());
            $this->reassignAdviserId = $this->application->assigned_adviser_id;

            showMessageAlert('Application claimed and locked to your desk.', 3500, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function reassignFile(AdmissionReviewService $reviewService): void
    {
        try {
            if (!$this->reassignAdviserId) {
                throw new DomainException('Please select an officer to reassign this application to.');
            }

            $this->application = $reviewService->reassignApplication(
                $this->application,
                Auth::user(),
                $this->reassignAdviserId,
                $this->reassignReason
            );
            $this->reassignReason = '';

            showMessageAlert(
                "Application reassigned to {$this->application->assignedAdviser?->name}.",
                3500,
                MessageAlertEnum::SUCCESS
            );
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function markDocument(int $documentId, string $decision, AdmissionReviewService $reviewService): void
    {
        try {
            $doc = ApplicationDocument::where('application_id', $this->application->id)->findOrFail($documentId);
            $note = $this->docRejectionNotes[$documentId] ?? null;

            $reviewService->reviewDocument($doc, Auth::user(), $decision, $note);
            $this->application = $reviewService->getApplicationDetails($this->application->id);

            showMessageAlert("Document marked as {$decision}.", 3000, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4000, MessageAlertEnum::ERROR);
        }
    }

    public function verifyCredentials(AdmissionReviewService $reviewService): void
    {
        try {
            $reviewService->verifyApplication($this->application, Auth::user());
            $this->application = $reviewService->getApplicationDetails($this->application->id);

            showMessageAlert('Application credentials verified!', 3500, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function returnForCorrection(AdmissionReviewService $reviewService): void
    {
        try {
            $reviewService->returnApplication($this->application, Auth::user(), $this->rejectionReason);
            $this->application = $reviewService->getApplicationDetails($this->application->id);

            showMessageAlert('Application returned to applicant with correction notes.', 4000, MessageAlertEnum::WARNING);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function issueOffer(AdmissionReviewService $reviewService): void
    {
        try {
            if (!$this->approvedProgrammeId) {
                throw new DomainException('Please select a programme for the admission offer.');
            }

            if (!$this->approvedLevel) {
                throw new DomainException('Please select an entry level for the admission offer.');
            }

            if (!$this->approvedCohortId) {
                throw new DomainException('Please confirm the cohort for the admission offer.');
            }

            $reviewService->issueAdmissionOffer(
                $this->application,
                Auth::user(),
                $this->approvedProgrammeId,
                $this->approvedLevel,
                $this->approvedCohortId
            );

            $this->application = $reviewService->getApplicationDetails($this->application->id);
            showMessageAlert('Provisional Admission Offer issued successfully!', 4000, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function confirmVideoKyc(ClearanceService $clearanceService, AdmissionReviewService $reviewService): void
    {
        try {
            $clearanceService->verifyVideoKyc($this->application, Auth::user(), $this->kycNotes);
            $this->application = $reviewService->getApplicationDetails($this->application->id);

            showMessageAlert('Video KYC marked as verified!', 3500, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function approveClearance(ClearanceService $clearanceService, AdmissionReviewService $reviewService): void
    {
        try {
            $clearanceService->approveFinalClearance($this->application, Auth::user(), $this->kycNotes);
            $this->application = $reviewService->getApplicationDetails($this->application->id);

            showMessageAlert('Candidate cleared! School Fees payment is now unlocked.', 4000, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function render(AcademicRepository $academics, AdmissionReviewService $reviewService)
    {
        return view('livewire.staff.application-show', [
            'programmes' => $academics->getOpenProgrammes(),
            'levels' => $academics->getLevels(),
            'cohorts' => $academics->getCohorts(),
            'reviewers' => Auth::user()->role === UserRole::SUPER_ADMIN
                ? $reviewService->getAssignableReviewers()
                : collect(),
        ]);
    }
}
