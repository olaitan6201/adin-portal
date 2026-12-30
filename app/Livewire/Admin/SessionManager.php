<?php

namespace App\Livewire\Admin;

use App\Enums\MessageAlertEnum;
use App\Models\AcademicSession;
use App\Services\Admin\AdminManagementService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Academic Sessions Setup')]
class SessionManager extends Component
{
    // Session Form Properties
    public ?int $editingId = null;
    public string $name = '';
    public string $short_year = '';
    public bool $is_active = false;
    public bool $admissions_open = true;

    // Cohort Form Properties
    public ?int $editingCohortId = null;
    public ?int $cohort_session_id = null;
    public string $cohort_name = '';
    public string $cohort_code = '';
    public ?string $cohort_application_opens_at = null;
    public ?string $cohort_application_closes_at = null;
    public ?string $cohort_starts_at = null;
    public ?string $cohort_ends_at = null;
    public bool $cohort_is_active = true;

    public function edit(int $sessionId, AdminManagementService $service): void
    {
        $data = $service->getSessionForEdit($sessionId);

        $this->editingId = $data['id'];
        $this->name = $data['name'];
        $this->short_year = $data['short_year'];
        $this->is_active = $data['is_active'];
        $this->admissions_open = $data['admissions_open'];
    }

    public function save(AdminManagementService $service): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:30'],
            'short_year' => ['required', 'string', 'max:10'],
        ]);

        $service->saveSession($this->editingId, [
            'name' => $this->name,
            'short_year' => $this->short_year,
            'is_active' => $this->is_active,
            'admissions_open' => $this->admissions_open,
        ]);

        $this->reset(['editingId', 'name', 'short_year', 'is_active', 'admissions_open']);
        showMessageAlert('Academic session saved.', 3500, MessageAlertEnum::SUCCESS);
    }

    public function resetSessionForm(): void
    {
        $this->reset(['editingId', 'name', 'short_year', 'is_active', 'admissions_open']);
        $this->admissions_open = true;
        $this->resetValidation();
    }

    public function startNewCohort(int $sessionId, AdminManagementService $service): void
    {
        $this->resetCohortForm();
        $this->cohort_session_id = $sessionId;

        $session = AcademicSession::withCount('cohorts')->find($sessionId);
        if ($session) {
            $nextNumber = $session->cohorts_count + 1;
            $this->cohort_name = "Cohort {$nextNumber}";
            $this->cohort_code = "C{$nextNumber}";
        }

        $this->dispatch('focus-cohort-form');
    }

    public function editCohort(int $cohortId, AdminManagementService $service): void
    {
        $data = $service->getCohortForEdit($cohortId);

        $this->editingCohortId = $data['id'];
        $this->cohort_session_id = $data['academic_session_id'];
        $this->cohort_name = $data['name'];
        $this->cohort_code = $data['code'];
        $this->cohort_application_opens_at = $data['application_opens_at'];
        $this->cohort_application_closes_at = $data['application_closes_at'];
        $this->cohort_starts_at = $data['starts_at'];
        $this->cohort_ends_at = $data['ends_at'];
        $this->cohort_is_active = $data['is_active'];
    }

    public function saveCohort(AdminManagementService $service): void
    {
        $this->validate([
            'cohort_session_id' => ['required', 'exists:academic_sessions,id'],
            'cohort_name' => ['required', 'string', 'max:60'],
            'cohort_code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('cohorts', 'code')
                    ->where('academic_session_id', $this->cohort_session_id)
                    ->ignore($this->editingCohortId),
            ],
            'cohort_application_opens_at' => ['nullable', 'date'],
            'cohort_application_closes_at' => ['nullable', 'date', 'after_or_equal:cohort_application_opens_at'],
            'cohort_starts_at' => ['nullable', 'date'],
            'cohort_ends_at' => ['nullable', 'date', 'after_or_equal:cohort_starts_at'],
        ]);

        $service->saveCohort($this->editingCohortId, [
            'academic_session_id' => $this->cohort_session_id,
            'name' => $this->cohort_name,
            'code' => $this->cohort_code,
            'application_opens_at' => $this->cohort_application_opens_at,
            'application_closes_at' => $this->cohort_application_closes_at,
            'starts_at' => $this->cohort_starts_at,
            'ends_at' => $this->cohort_ends_at,
            'is_active' => $this->cohort_is_active,
        ]);

        $this->resetCohortForm();
        showMessageAlert('Cohort saved successfully.', 3500, MessageAlertEnum::SUCCESS);
    }

    public function toggleCohortStatus(int $cohortId, AdminManagementService $service): void
    {
        $cohort = $service->toggleCohortStatus($cohortId);
        $state = $cohort->is_active ? 'opened for applications' : 'closed';

        showMessageAlert("{$cohort->name} ({$cohort->code}) {$state}.", 3000, MessageAlertEnum::SUCCESS);
    }

    public function resetCohortForm(): void
    {
        $this->reset([
            'editingCohortId',
            'cohort_session_id',
            'cohort_name',
            'cohort_code',
            'cohort_application_opens_at',
            'cohort_application_closes_at',
            'cohort_starts_at',
            'cohort_ends_at',
        ]);
        $this->cohort_is_active = true;
        $this->resetValidation();
    }

    public function render(AdminManagementService $service)
    {
        return view(
            'livewire.admin.session-manager',
            $service->getSessionsScreenData()
        );
    }
}
