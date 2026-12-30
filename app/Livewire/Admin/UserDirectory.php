<?php

namespace App\Livewire\Admin;

use App\Enums\MessageAlertEnum;
use App\Services\Admin\AdminManagementService;
use App\Services\Admissions\ApplicationWizardService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Applicant & Student Directory')]
class UserDirectory extends Component
{
    use WithPagination, WithFileUploads;

    public string $search = '';
    public string $roleFilter = '';
    public ?int $cohortFilter = null;

    public ?int $selectedUserId = null;
    public bool $isEditingBiodata = false;
    public array $biodataForm = [];
    public ?int $resetUserId = null;
    public string $newPassword = '';
    public $newPassport = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCohortFilter(): void
    {
        $this->resetPage();
    }

    public function updatedBiodataFormStateId(): void
    {
        $this->biodataForm['lga_id'] = null;
    }

    public function inspectUser(int $userId, AdminManagementService $service): void
    {
        $this->selectedUserId = $userId;
        $this->isEditingBiodata = false;
        $this->populateBiodataForm($service);
    }

    public function closeInspectModal(): void
    {
        $this->selectedUserId = null;
        $this->isEditingBiodata = false;
        $this->biodataForm = [];
    }

    public function toggleEditBiodata(AdminManagementService $service): void
    {
        $this->isEditingBiodata = !$this->isEditingBiodata;
        if ($this->isEditingBiodata && $this->selectedUserId) {
            $this->populateBiodataForm($service);
        }
    }

    protected function populateBiodataForm(AdminManagementService $service): void
    {
        $user = $service->getUserFullProfile($this->selectedUserId);
        $app = $user->applications->sortByDesc('id')->first();

        $this->biodataForm = [
            'name' => $user->name ?? '',
            'email' => $user->email ?? '',
            'first_name' => $app?->first_name ?? '',
            'middle_name' => $app?->middle_name ?? '',
            'last_name' => $app?->last_name ?? '',
            'date_of_birth' => $app?->date_of_birth ? Carbon::parse($app->date_of_birth)->format('Y-m-d') : '',
            'gender' => $app?->gender ?? '',
            'nin' => $app?->nin ?? '',
            'cohort_id' => $app?->cohort_id ?? '',
            'whatsapp_number' => $app?->whatsapp_number ?? '',
            'country_id' => $app?->country_id,
            'nationality' => $app?->nationality ?? 'Nigerian',
            'state_id' => $app?->state_id,
            'lga_id' => $app?->lga_id,
            'residential_address' => $app?->residential_address ?? '',
            'entry_mode' => $app?->entry_mode ?? '',
            'first_choice_programme_id' => $app?->first_choice_programme_id,
            'second_choice_programme_id' => $app?->second_choice_programme_id,
            'approved_programme_id' => $app?->approved_programme_id,
            'next_of_kin_name' => $app?->next_of_kin_name ?? '',
            'next_of_kin_phone' => $app?->next_of_kin_phone ?? '',
            'next_of_kin_relationship' => $app?->next_of_kin_relationship ?? '',
            'next_of_kin_address' => $app?->next_of_kin_address ?? '',
        ];
    }

    public function saveBiodata(
        AdminManagementService   $service,
        ApplicationWizardService $wizardService
    ): void
    {
        if (!$this->selectedUserId) {
            return;
        }

        $this->validate([
            'newPassport' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'biodataForm.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->selectedUserId)],
            'biodataForm.first_name' => ['required', 'string', 'max:100'],
            'biodataForm.middle_name' => ['nullable', 'string', 'max:100'],
            'biodataForm.last_name' => ['required', 'string', 'max:100'],
            'biodataForm.date_of_birth' => ['nullable', 'date'],
            'biodataForm.gender' => ['nullable', 'string', 'max:20'],
            'biodataForm.nin' => ['nullable', 'string', 'max:20'],
            'biodataForm.cohort_id' => ['nullable', 'integer', 'exists:cohorts,id'],
            'biodataForm.whatsapp_number' => ['nullable', 'string', 'max:25'],
            'biodataForm.country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'biodataForm.nationality' => ['nullable', 'string', 'max:80'],
            'biodataForm.state_id' => ['nullable', 'integer', 'exists:states,id'],
            'biodataForm.lga_id' => ['nullable', 'integer', 'exists:lgas,id'],
            'biodataForm.residential_address' => ['nullable', 'string', 'max:500'],
            'biodataForm.entry_mode' => ['nullable', 'string', 'max:40'],
            'biodataForm.first_choice_programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'biodataForm.second_choice_programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'biodataForm.approved_programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'biodataForm.next_of_kin_name' => ['nullable', 'string', 'max:255'],
            'biodataForm.next_of_kin_phone' => ['nullable', 'string', 'max:25'],
            'biodataForm.next_of_kin_relationship' => ['nullable', 'string', 'max:60'],
            'biodataForm.next_of_kin_address' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $cleaned = array_map(fn($val) => $val === '' ? null : $val, $this->biodataForm);

            $service->updateUserBiodata($this->selectedUserId, $cleaned, $this->newPassport, $wizardService);
            $this->reset(['isEditingBiodata', 'newPassport']);

            showMessageAlert('Student/Applicant biodata and passport updated.', 3500, MessageAlertEnum::SUCCESS);
        } catch (\DomainException $e) {
            showMessageAlert($e->getMessage(), 5000, MessageAlertEnum::ERROR);
        }
    }

    public function openResetModal(int $userId): void
    {
        $this->resetUserId = $userId;
        $this->newPassword = '';
    }

    public function closeResetModal(): void
    {
        $this->resetUserId = null;
        $this->newPassword = '';
    }

    public function submitPasswordReset(AdminManagementService $service): void
    {
        $this->validate([
            'resetUserId' => ['required', 'integer', 'exists:users,id'],
            'newPassword' => ['required', 'string', 'min:8'],
        ]);

        $user = $service->resetUserPassword($this->resetUserId, $this->newPassword);
        $this->closeResetModal();
        showMessageAlert("Password updated for {$user->name}.", 4000, MessageAlertEnum::SUCCESS);
    }

    public function toggleStatus(int $userId, AdminManagementService $service): void
    {
        $user = $service->toggleUserActive($userId);
        showMessageAlert(
            "{$user->name} is now " . ($user->is_active ? 'Active' : 'Suspended') . '.',
            3000,
            MessageAlertEnum::SUCCESS
        );
    }

    public function render(AdminManagementService $service)
    {
        $selectedStateId = !empty($this->biodataForm['state_id'])
            ? (int)$this->biodataForm['state_id']
            : null;

        $lookups = $this->isEditingBiodata
            ? $service->getBiodataLookupOptions($selectedStateId)
            : ['programmes' => collect(), 'countries' => collect(), 'states' => collect(), 'lgas' => collect()];

        return view('livewire.admin.user-directory', [
            'users' => $service->getDirectoryUsers($this->search, $this->roleFilter, $this->cohortFilter ?: null),
            'filterCohorts' => $service->getAllCohortsForFilter(),
            'selectedUser' => $this->selectedUserId
                ? $service->getUserFullProfile($this->selectedUserId)
                : null,
            ...$lookups,
        ]);
    }
}
