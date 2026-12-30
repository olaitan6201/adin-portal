<?php

namespace App\Livewire\Admin;

use App\Enums\MessageAlertEnum;
use App\Services\Admin\AdminManagementService;
use DomainException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Admission Subjects Manager')]
class SubjectManager extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $editingId = null;
    public string $name = '';
    public string $code = '';
    public bool $is_active = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function edit(int $id, AdminManagementService $service): void
    {
        $subject = $service->getSubjectForEdit($id);

        $this->editingId = $subject->id;
        $this->name = $subject->name;
        $this->code = $subject->code;
        $this->is_active = (bool)$subject->is_active;
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'code']);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function save(AdminManagementService $service): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('subjects', 'name')->ignore($this->editingId)],
            'code' => ['required', 'string', 'max:20', Rule::unique('subjects', 'code')->ignore($this->editingId)],
            'is_active' => ['boolean'],
        ]);

        $subject = $service->saveSubject($this->editingId, [
            'name' => $this->name,
            'code' => $this->code,
            'is_active' => $this->is_active,
        ]);

        $action = $this->editingId ? 'updated' : 'added';
        $this->resetForm();

        showMessageAlert("Subject ({$subject->code} - {$subject->name}) {$action}.", 3000, MessageAlertEnum::SUCCESS);
    }

    public function toggleActive(int $id, AdminManagementService $service): void
    {
        $subject = $service->toggleSubjectStatus($id);
        showMessageAlert(
            "{$subject->name} is now " . ($subject->is_active ? 'Active' : 'Inactive') . '.',
            2500,
            MessageAlertEnum::SUCCESS
        );
    }

    public function delete(int $id, AdminManagementService $service): void
    {
        try {
            $service->deleteSubject($id);
            if ($this->editingId === $id) {
                $this->resetForm();
            }
            showMessageAlert('Subject deleted.', 3000, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 5000, MessageAlertEnum::ERROR);
        }
    }

    public function render(AdminManagementService $service)
    {
        return view('livewire.admin.subject-manager', [
            'subjects' => $service->getSubjects($this->search),
        ]);
    }
}
