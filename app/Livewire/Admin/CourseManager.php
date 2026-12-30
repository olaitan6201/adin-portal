<?php

namespace App\Livewire\Admin;

use App\Enums\MessageAlertEnum;
use App\Services\Admin\AdminManagementService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.admin')]
#[Title('Curriculum & Course Setup')]
class CourseManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    public ?int $editingId = null;
    public ?int $programme_id = null;
    public string $code = '';
    public string $title = '';
    public int $credit_units = 2;
    public int $level = 100;
    public string $semester = 'First';
    public bool $is_elective = false;
    public bool $is_active = true;

    public string $filterProgramme = '';

    public $importFile = null;
    public ?int $importProgrammeId = null;
    public array $importErrors = [];

    public function updatingFilterProgramme(): void
    {
        $this->resetPage();
    }

    public function edit(int $courseId, AdminManagementService $service): void
    {
        $data = $service->getCourseForEdit($courseId);

        $this->editingId = $data['id'];
        $this->programme_id = $data['programme_id'];
        $this->code = $data['code'];
        $this->title = $data['title'];
        $this->credit_units = $data['credit_units'];
        $this->level = $data['level'];
        $this->semester = $data['semester'];
        $this->is_elective = $data['is_elective'];
        $this->is_active = $data['is_active'];
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'code', 'title', 'is_elective']);
        $this->credit_units = 2;
        $this->level = 100;
        $this->semester = 'First';
        $this->is_active = true;
    }

    public function save(AdminManagementService $service): void
    {
        $this->validate([
            'programme_id' => ['required', 'integer', 'exists:programmes,id'],
            'code' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:255'],
            'credit_units' => ['required', 'integer', 'min:1', 'max:12'],
            'level' => ['required', 'integer', 'exists:levels,code'],
            'semester' => ['required', 'in:First,Second'],
        ]);

        $service->saveCourse($this->editingId, [
            'programme_id' => $this->programme_id,
            'code' => strtoupper(trim($this->code)),
            'title' => trim($this->title),
            'credit_units' => $this->credit_units,
            'level' => $this->level,
            'semester' => $this->semester,
            'is_elective' => $this->is_elective,
            'is_active' => $this->is_active,
        ]);

        $this->reset(['editingId', 'code', 'title', 'is_elective']);
        showMessageAlert('Course saved.', 3500, MessageAlertEnum::SUCCESS);
    }

    public function downloadSampleTemplate(AdminManagementService $service)
    {
        $template = $service->getCourseImportTemplate();

        return response()->streamDownload(function () use ($template) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $template['headers']);
            foreach ($template['rows'] as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'courses_upload_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importCourses(AdminManagementService $service): void
    {
        $this->importErrors = [];

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
            'importProgrammeId' => ['nullable', 'integer', 'exists:programmes,id'],
        ]);

        try {
            $result = $service->importCoursesFromSpreadsheet(
                $this->importFile->getRealPath(),
                strtolower($this->importFile->getClientOriginalExtension()),
                $this->importProgrammeId
            );

            $this->importErrors = $result['errors'];
            $this->reset('importFile');

            if ($result['imported'] > 0) {
                showMessageAlert(
                    "{$result['imported']} course(s) imported successfully" . (count($result['errors']) ? ' with some row warnings.' : '!'),
                    4500,
                    count($result['errors']) ? MessageAlertEnum::WARNING : MessageAlertEnum::SUCCESS
                );
            } else {
                showMessageAlert('No courses were imported. Check the row errors below.', 4500, MessageAlertEnum::ERROR);
            }
        } catch (Throwable $e) {
            showMessageAlert($e->getMessage(), 5000, MessageAlertEnum::ERROR);
        }
    }

    public function render(AdminManagementService $service)
    {
        $programmeFilter = $this->filterProgramme !== '' ? (int)$this->filterProgramme : null;

        return view(
            'livewire.admin.course-manager',
            $service->getCoursesScreenData($programmeFilter)
        );
    }
}
