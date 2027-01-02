<?php

namespace Tests\Support;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\ClearanceRecord;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Programme;
use App\Models\StudentRecord;
use App\Models\User;

trait CreatesSyntheticStudentSsoFixtures
{
    private static int $matricSequence = 0;

    protected function createSyntheticStudent(
        array $userAttributes = [],
        array $applicationAttributes = [],
        array $studentAttributes = [],
        bool $withClearance = true,
        array $clearanceAttributes = [],
    ): array {
        $user = User::factory()->create(array_merge([
            'role' => UserRole::STUDENT,
            'is_active' => true,
        ], $userAttributes));

        $faculty = Faculty::firstOrCreate(
            ['code' => 'SYN'],
            ['name' => 'Synthetic Faculty', 'is_active' => true]
        );
        $department = Department::firstOrCreate(
            ['code' => 'SYN-CSC'],
            ['faculty_id' => $faculty->id, 'name' => 'Synthetic Computing', 'is_active' => true]
        );
        $programme = Programme::firstOrCreate(
            ['code' => 'SYN-CSC'],
            [
                'department_id' => $department->id,
                'name' => 'Synthetic Computing Programme',
                'award_type' => 'B.Sc.',
                'duration_years' => 4,
            ]
        );
        $session = AcademicSession::firstOrCreate(
            ['name' => '2026/2027'],
            ['short_year' => '26', 'is_current' => true, 'admissions_open' => true]
        );
        $cohort = $this->syntheticRolloutCohort();

        $application = Application::create(array_merge([
            'user_id' => $user->id,
            'academic_session_id' => $session->id,
            'cohort_id' => $cohort->id,
            'first_choice_programme_id' => $programme->id,
            'approved_programme_id' => $programme->id,
            'first_name' => 'Synthetic',
            'last_name' => 'Student',
            'status' => ApplicationStatus::CLEARED,
            'cleared_at' => now(),
        ], $applicationAttributes));

        $clearance = null;
        if ($withClearance) {
            $clearance = ClearanceRecord::create(array_merge([
                'application_id' => $application->id,
                'guarantor_signed' => true,
                'attestation_signed' => true,
                'video_kyc_completed' => true,
                'cleared_at' => now(),
            ], $clearanceAttributes));
        }

        $studentRecord = StudentRecord::create(array_merge([
            'user_id' => $user->id,
            'application_id' => $application->id,
            'programme_id' => $programme->id,
            'entry_session_id' => $session->id,
            'cohort_id' => $cohort->id,
            'matric_number' => 'SYN-MAT-'.(++self::$matricSequence),
            'current_level' => 100,
            'academic_status' => 'active',
        ], $studentAttributes));

        return [
            'user' => $user,
            'application' => $application,
            'clearance' => $clearance,
            'studentRecord' => $studentRecord,
            'programme' => $programme,
            'session' => $session,
            'cohort' => $cohort,
        ];
    }

    protected function syntheticRolloutCohort(): Cohort
    {
        $session = AcademicSession::firstOrCreate(
            ['name' => '2026/2027'],
            ['short_year' => '26', 'is_current' => true, 'admissions_open' => true]
        );

        return Cohort::firstOrCreate(
            ['academic_session_id' => $session->id, 'code' => 'SYN-ROLLOUT'],
            ['name' => 'Synthetic Rollout Cohort', 'is_active' => true]
        );
    }

    protected function registerSyntheticCourse(StudentRecord $studentRecord, string $code = 'CSC101'): CourseRegistration
    {
        $course = Course::firstOrCreate(
            ['programme_id' => $studentRecord->programme_id, 'code' => $code],
            [
                'title' => 'Synthetic Course '.$code,
                'credit_units' => 2,
                'level' => 100,
                'semester' => 'First',
                'is_elective' => false,
                'is_active' => true,
            ]
        );

        return CourseRegistration::create([
            'student_record_id' => $studentRecord->id,
            'academic_session_id' => $studentRecord->entry_session_id,
            'course_id' => $course->id,
            'semester' => 'First',
            'level' => 100,
            'code' => $course->code,
            'title' => $course->title,
            'credit_units' => $course->credit_units,
            'status' => 'registered',
            'registered_at' => now(),
        ]);
    }
}
