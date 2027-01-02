<?php

namespace App\Livewire\Student;

use App\Enums\MessageAlertEnum;
use App\Services\Sso\StudentApplicationLinks;
use App\Services\Sso\StudentIdentity;
use App\Services\Student\StudentPortalService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.student')]
#[Title('Student Portal')]
class StudentDashboard extends Component
{
    public ?int $selectedSessionId = null;

    public string $semester = 'First';

    public array $selectedCourseIds = [];

    public function mount(StudentPortalService $portalService): void
    {
        try {
            $data = $portalService->getDashboardData(Auth::id(), $this->semester, $this->selectedSessionId);
            $this->selectedSessionId = $data['selectedSession']->id;
            $this->syncSelectedCourses($data);
        } catch (DomainException $e) {
            session()->flash('status', $e->getMessage());
            $this->redirect(route('applicant.dashboard'), navigate: true);
        }
    }

    public function updatedSelectedSessionId(StudentPortalService $portalService): void
    {
        $data = $portalService->getDashboardData(Auth::id(), $this->semester, $this->selectedSessionId);
        $this->syncSelectedCourses($data);
    }

    public function updatedSemester(StudentPortalService $portalService): void
    {
        $data = $portalService->getDashboardData(Auth::id(), $this->semester, $this->selectedSessionId);
        $this->syncSelectedCourses($data);
    }

    public function saveCourses(StudentPortalService $portalService): void
    {
        try {
            $data = $portalService->getDashboardData(Auth::id(), $this->semester, $this->selectedSessionId);

            if (! $data['isCurrentSession']) {
                throw new DomainException('Historical sessions are read-only. Switch to the active session to register courses.');
            }

            $portalService->syncCourseRegistration($data['student'], $this->semester, $this->selectedCourseIds);

            showMessageAlert("{$this->semester} Semester course registration saved!", 3500, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    private function syncSelectedCourses(array $data): void
    {
        $this->selectedCourseIds = $data['registeredCourses']
            ->pluck('course_id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function render(StudentPortalService $portalService, StudentApplicationLinks $links): View
    {
        $data = $portalService->getDashboardData(Auth::id(), $this->semester, $this->selectedSessionId);
        $identity = request()->attributes->get(StudentIdentity::class);
        $data['applicationLinks'] = $identity instanceof StudentIdentity && $identity->userId === Auth::id()
            ? $links->forStudent($identity)
            : [];

        return view('livewire.student.student-dashboard', $data);
    }
}
