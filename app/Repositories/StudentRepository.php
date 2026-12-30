<?php

namespace App\Repositories;

use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\StudentRecord;
use Illuminate\Support\Collection;

class StudentRepository
{
    public function findByUserId(int $userId): ?StudentRecord
    {
        return StudentRecord::with([
            'user',
            'programme.department.faculty',
            'entrySession',
            'application.payments',
            'application.documents',
        ])->where('user_id', $userId)->first();
    }

    public function getAvailableCourses(int $programmeId, int $level, string $semester = 'First'): Collection
    {
        return Course::where('programme_id', $programmeId)
            ->where('level', $level)
            ->where('semester', $semester)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
    }

    public function getRegisteredCourses(int $studentRecordId, int $sessionId, string $semester = 'First'): Collection
    {
        return CourseRegistration::with('course')
            ->where('student_record_id', $studentRecordId)
            ->where('academic_session_id', $sessionId)
            ->where('semester', $semester)
            ->get();
    }
}
