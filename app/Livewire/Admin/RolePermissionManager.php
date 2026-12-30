<?php

namespace App\Livewire\Admin;

use App\Enums\MessageAlertEnum;
use App\Services\Admin\AdminManagementService;
use DomainException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Staff Accounts & Role Permissions')]
class RolePermissionManager extends Component
{
    // Staff Form
    public ?int $editingStaffId = null;
    public string $name = '';
    public string $username = '';
    public string $email = '';
    public string $phone = '';
    public string $role = 'bursary';
    public string $password = '';
    public bool $is_active = true;

    // Role Permissions Matrix
    public string $selectedRole = 'bursary';
    public array $assignedPermissionIds = [];

    public function mount(AdminManagementService $service): void
    {
        $this->assignedPermissionIds = $service->getPermissionIdsForRole($this->selectedRole);
    }

    public function updatedSelectedRole(AdminManagementService $service): void
    {
        $this->assignedPermissionIds = $service->getPermissionIdsForRole($this->selectedRole);
    }

    public function savePermissions(AdminManagementService $service): void
    {
        $service->syncRolePermissions($this->selectedRole, $this->assignedPermissionIds);
        showMessageAlert('Role permissions saved.', 3500, MessageAlertEnum::SUCCESS);
    }

    public function editStaff(int $staffId, AdminManagementService $service): void
    {
        try {
            $data = $service->getStaffForEdit($staffId);

            $this->editingStaffId = $data['id'];
            $this->name = $data['name'];
            $this->username = $data['username'];
            $this->email = $data['email'];
            $this->phone = $data['phone'];
            $this->role = $data['role'];
            $this->password = '';
            $this->is_active = $data['is_active'];
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4000, MessageAlertEnum::ERROR);
        }
    }

    public function saveStaff(AdminManagementService $service): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', Rule::unique('users', 'username')->ignore($this->editingStaffId)],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($this->editingStaffId)],
            'phone' => ['required', 'string', 'max:25', Rule::unique('users', 'phone')->ignore($this->editingStaffId)],
            'role' => ['required', 'string'],
            'password' => $this->editingStaffId ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'],
        ]);

        try {
            $service->createOrUpdateStaff($this->editingStaffId, [
                'name' => $this->name,
                'username' => $this->username,
                'email' => $this->email,
                'phone' => $this->phone,
                'role' => $this->role,
                'password' => $this->password,
                'is_active' => $this->is_active,
            ]);

            $this->reset(['editingStaffId', 'name', 'phone', 'username', 'email', 'password']);
            $this->role = 'bursary';
            $this->is_active = true;
            showMessageAlert('Staff account saved.', 3500, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4000, MessageAlertEnum::ERROR);
        }
    }

    public function render(AdminManagementService $service)
    {
        return view(
            'livewire.admin.role-permission-manager',
            $service->getRolePermissionScreenData()
        );
    }
}
