<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\StudentRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudentDocumentController extends Controller
{
    public function admissionLetter(): View
    {
        $application = $this->resolveApplication();

        $isOfferedOrBeyond = in_array($application->status, [
                ApplicationStatus::OFFERED,
                ApplicationStatus::ACCEPTED,
                ApplicationStatus::CLEARED,
                ApplicationStatus::ENROLLED,
            ], true) || filled($application->approved_programme_id);

        abort_unless($isOfferedOrBeyond, 403, 'Admission letter is only available after an admission offer.');

        return view('student.print.admission-letter', [
            'student' => $application->studentRecord,
            'application' => $application,
        ]);
    }

    public function biodata(): View
    {
        $application = $this->resolveApplication();

        abort_if($application->status === ApplicationStatus::DRAFT, 403, 'Submit your application before printing your biodata form.');

        $passport = $application->documents
            ->firstWhere('document_type', DocumentType::PASSPORT);

        return view('student.print.biodata', [
            'student' => $application->studentRecord,
            'application' => $application,
            'passport' => $passport,
        ]);
    }

    public function courseForm(Request $request): View
    {
        $student = $this->resolveStudentRecord();
        $semester = in_array($request->query('semester'), ['First', 'Second'], true)
            ? $request->query('semester')
            : 'First';

        $activeSession = AcademicSession::where('is_current', true)->first()
            ?? $student->entrySession;

        $registrations = $student->courseRegistrations()
            ->where('academic_session_id', $activeSession->id)
            ->where('semester', $semester)
            ->orderBy('code')
            ->get();

        $passport = $student->application?->documents
            ->firstWhere('document_type', DocumentType::PASSPORT);

        return view('student.print.course-form', [
            'student' => $student,
            'session' => $activeSession,
            'semester' => $semester,
            'registrations' => $registrations,
            'passport' => $passport,
        ]);
    }

    protected function resolveApplication(): Application
    {
        return Application::with([
            'user',
            'session',
            'country',
            'state',
            'lgaRecord',
            'documents',
            'approvedProgramme.department.faculty',
            'firstChoiceProgramme.department.faculty',
            'studentRecord.user',
            'studentRecord.programme.department.faculty',
            'studentRecord.entrySession',
        ])->where('user_id', Auth::id())->latest()->firstOrFail();
    }

    protected function resolveStudentRecord(): StudentRecord
    {
        return StudentRecord::with([
            'user',
            'programme.department.faculty',
            'entrySession',
            'application.country',
            'application.state',
            'application.lgaRecord',
            'application.documents',
            'application.approvedProgramme.department.faculty',
            'application.firstChoiceProgramme.department.faculty',
        ])->where('user_id', Auth::id())->firstOrFail();
    }
}
