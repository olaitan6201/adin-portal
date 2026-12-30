<?php

namespace App\Services\Student;

use App\Enums\PaymentStatus;
use App\Models\AcademicSession;
use App\Models\CourseRegistration;
use App\Models\StudentRecord;
use App\Repositories\StudentRepository;
use App\Services\Notifications\PortalNotificationService;
use DomainException;
use Illuminate\Support\Facades\DB;

class StudentPortalService
{
    public function __construct(
        protected StudentRepository         $students,
        protected PortalNotificationService $notifications,
    )
    {
    }

    public const int MAX_CREDIT_UNITS = 24;

    public function getDashboardData(int $userId, string $semester = 'First', ?int $sessionId = null): array
    {
        $student = $this->students->findByUserId($userId);

        if (!$student) {
            throw new DomainException('Student record not found. Please complete tuition payment first.');
        }

        $activeSession = AcademicSession::where('is_current', true)->first() ?? $student->entrySession;

        $allPaidPayments = $student->application
            ? $student->application->payments->where('status', PaymentStatus::SUCCESS)
            : collect();

        $sessionIds = collect([$activeSession?->id, $student->entry_session_id])
            ->merge(
                CourseRegistration::where('student_record_id', $student->id)
                    ->pluck('academic_session_id')
            )
            ->merge(
                $allPaidPayments->pluck('academic_session_id')
            )
            ->filter()
            ->unique()
            ->values();

        $availableSessions = AcademicSession::whereIn('id', $sessionIds)
            ->orderByDesc('name')
            ->get();

        $selectedSession = ($sessionId ? $availableSessions->firstWhere('id', $sessionId) : null)
            ?? $activeSession
            ?? $availableSessions->first();

        $isCurrentSession = $selectedSession && $activeSession && $selectedSession->id === $activeSession->id;


        $registeredCourses = $selectedSession
            ? $this->students->getRegisteredCourses($student->id, $selectedSession->id, $semester)
            : collect();


        $availableCourses = $isCurrentSession
            ? $this->students->getAvailableCourses($student->programme_id, $student->current_level, $semester)
            : collect();

        $paidPayments = $selectedSession
            ? $allPaidPayments->filter(
                fn($pay) => $pay->academic_session_id === $selectedSession->id || is_null($pay->academic_session_id)
            )->values()
            : $allPaidPayments;

        $totalTuition = (float)$student->total_tuition_billed;
        $tuitionPaid = (float)$student->total_tuition_paid;
        $balance = max(0, $totalTuition - $tuitionPaid);

        return [
            'student' => $student,
            'availableSessions' => $availableSessions,
            'selectedSession' => $selectedSession,
            'isCurrentSession' => $isCurrentSession,
            'availableCourses' => $availableCourses,
            'registeredCourses' => $registeredCourses,
            'paidPayments' => $paidPayments,
            'totalTuition' => $totalTuition,
            'tuitionPaid' => $tuitionPaid,
            'balance' => $balance,
        ];
    }

    public function syncCourseRegistration(StudentRecord $student, string $semester, array $courseIds): void
    {
        if (empty($courseIds)) {
            throw new DomainException('Please select at least one course to register.');
        }

        $validCourses = $this->students->getAvailableCourses($student->programme_id, $student->current_level, $semester)
            ->whereIn('id', $courseIds);

        $totalUnits = $validCourses->sum('credit_units');
        if ($totalUnits > self::MAX_CREDIT_UNITS) {
            throw new DomainException(
                'Maximum allowed credit load is ' . self::MAX_CREDIT_UNITS . " units (you selected {$totalUnits} units)."
            );
        }

        $balance = round(max(0, (float)$student->total_tuition_billed - (float)$student->total_tuition_paid), 2);
        if ($semester === 'Second' && $balance > 0) {
            throw new DomainException(
                'Please clear your outstanding tuition balance (₦' . number_format($balance, 2) . ') before registering Second Semester courses.'
            );
        }

        $sessionId = $student->entry_session_id;

        DB::transaction(function () use ($student, $sessionId, $semester, $validCourses, $totalUnits) {
            CourseRegistration::where('student_record_id', $student->id)
                ->where('academic_session_id', $sessionId)
                ->where('semester', $semester)
                ->whereNotIn('course_id', $validCourses->pluck('id'))
                ->delete();

            foreach ($validCourses as $course) {
                CourseRegistration::updateOrCreate(
                    [
                        'student_record_id' => $student->id,
                        'academic_session_id' => $sessionId,
                        'course_id' => $course->id,
                        'semester' => $semester,
                    ],
                    [
                        'level' => $course->level,
                        'code' => $course->code,
                        'title' => $course->title,
                        'credit_units' => $course->credit_units,
                        'status' => 'registered',
                        'registered_at' => now(),
                    ]
                );
            }

            DB::afterCommit(function () use ($student, $semester, $validCourses, $totalUnits) {
                $student->loadMissing(['user', 'entrySession', 'programme']);

                $registeredCourses = $validCourses->map(fn($course) => [
                    'code' => $course->code,
                    'title' => $course->title,
                    'units' => $course->credit_units,
                ])->values()->all();

                $sessionName = $student->entrySession?->name ?? 'Current Session';

                $this->notifications->notifyCourseRegistrationConfirmed(
                    $student,
                    $sessionName,
                    $semester,
                    $registeredCourses,
                    $totalUnits
                );
            });
        });
    }
}
