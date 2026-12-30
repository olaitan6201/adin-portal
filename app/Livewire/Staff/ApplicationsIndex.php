<?php

namespace App\Livewire\Staff;

use App\Enums\MessageAlertEnum;
use App\Models\Application;
use App\Services\Admissions\AdmissionReviewService;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.staff')]
#[Title('Applications Workbench')]
class ApplicationsIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $bucket = 'pool'; // 'pool' | 'mine' | 'all_assigned'

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    #[Url]
    public ?int $programmeId = null;

    public function updatedBucket(): void
    {
        $this->status = '';
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedProgrammeId(): void
    {
        $this->resetPage();
    }

    public function claimAndInspect(int $applicationId, AdmissionReviewService $reviewService)
    {
        try {
            $application = Application::findOrFail($applicationId);
            $reviewService->claimApplication($application, auth()->user());

            return $this->redirect(route('staff.applications.show', $applicationId), navigate: true);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function render(AdmissionReviewService $reviewService)
    {
        $data = $reviewService->getWorkbenchData(
            auth()->user(),
            $this->status ?: null,
            $this->search ?: null,
            $this->programmeId ?: null,
            $this->bucket ?: 'pool'
        );

        return view('livewire.staff.applications-index', $data);
    }
}
