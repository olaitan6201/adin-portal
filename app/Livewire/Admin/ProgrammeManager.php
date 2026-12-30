<?php

namespace App\Livewire\Admin;

use App\Enums\MessageAlertEnum;
use App\Services\Admin\AdminManagementService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Faculties, Departments & Programmes')]
class ProgrammeManager extends Component
{
    public string $faculty_name = '';
    public string $faculty_code = '';

    public ?int $dept_faculty_id = null;
    public string $dept_name = '';
    public string $dept_code = '';

    public ?int $editingProgrammeId = null;
    public ?int $department_id = null;
    public string $name = '';
    public string $code = '';
    public string $degree_awarded = 'B.Sc.';
    public int $duration_years = 4;
    public bool $is_active = true;

    public function createFaculty(AdminManagementService $service): void
    {
        $this->validate([
            'faculty_name' => ['required', 'string', 'max:255'],
            'faculty_code' => ['required', 'string', 'max:10'],
        ]);

        $service->saveFaculty(null, $this->faculty_name, $this->faculty_code);
        $this->reset(['faculty_name', 'faculty_code']);
        showMessageAlert('Faculty added.', 3000, MessageAlertEnum::SUCCESS);
    }

    public function createDepartment(AdminManagementService $service): void
    {
        $this->validate([
            'dept_faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'dept_name' => ['required', 'string', 'max:255'],
            'dept_code' => ['required', 'string', 'max:10'],
        ]);

        $service->saveDepartment(null, $this->dept_faculty_id, $this->dept_name, $this->dept_code);
        $this->reset(['dept_faculty_id', 'dept_name', 'dept_code']);
        showMessageAlert('Department added.', 3000, MessageAlertEnum::SUCCESS);
    }

    public function editProgramme(int $programmeId, AdminManagementService $service): void
    {
        $data = $service->getProgrammeForEdit($programmeId);

        $this->editingProgrammeId = $data['id'];
        $this->department_id = $data['department_id'];
        $this->name = $data['name'];
        $this->code = $data['code'];
        $this->degree_awarded = $data['degree_awarded'];
        $this->duration_years = $data['duration_years'];
        $this->is_active = $data['is_active'];
    }

    public function saveProgramme(AdminManagementService $service): void
    {
        $this->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:10'],
            'degree_awarded' => ['required', 'string', 'max:30'],
            'duration_years' => ['required', 'integer', 'min:1', 'max:7'],
        ]);

        $service->saveProgramme($this->editingProgrammeId, [
            'department_id' => $this->department_id,
            'name' => $this->name,
            'code' => $this->code,
            'degree_awarded' => $this->degree_awarded,
            'duration_years' => $this->duration_years,
            'is_active' => $this->is_active,
        ]);

        $this->reset(['editingProgrammeId', 'department_id', 'name', 'code', 'degree_awarded', 'duration_years']);
        $this->is_active = true;
        showMessageAlert('Programme saved.', 3500, MessageAlertEnum::SUCCESS);
    }

    public function render(AdminManagementService $service)
    {
        return view(
            'livewire.admin.programme-manager',
            $service->getProgrammesScreenData()
        );
    }
}
