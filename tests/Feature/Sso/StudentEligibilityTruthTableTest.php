<?php

namespace Tests\Feature\Sso;

use App\Enums\ApplicationStatus;
use App\Enums\Sso\StudentEligibilityReason;
use App\Enums\Sso\StudentEligibilityStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\Sso\StudentEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\TestCase;

class StudentEligibilityTruthTableTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use RefreshDatabase;

    public function test_cleared_and_enrolled_students_are_eligible(): void
    {
        $service = app(StudentEligibilityService::class);

        $cleared = $this->createSyntheticStudent();
        $clearedResult = $service->evaluate($cleared['user']);
        $this->assertSame(StudentEligibilityStatus::Eligible, $clearedResult->status);
        $this->assertSame($cleared['studentRecord']->id, $clearedResult->identity?->studentRecordId);
        $this->assertSame($cleared['user']->id, $clearedResult->identity?->userId);

        $enrolled = $this->createSyntheticStudent(
            applicationAttributes: [
                'status' => ApplicationStatus::ENROLLED,
                'enrolled_at' => now(),
            ],
            studentAttributes: ['academic_status' => 'provisional'],
        );
        $enrolledResult = $service->evaluate($enrolled['user']);
        $this->assertSame(StudentEligibilityStatus::Eligible, $enrolledResult->status);
    }

    public function test_non_student_roles_and_unknown_roles_are_denied(): void
    {
        $service = app(StudentEligibilityService::class);
        $roles = [
            UserRole::APPLICANT,
            UserRole::ADMISSION_SUPPORT,
            UserRole::REGISTRY,
            UserRole::BURSARY,
            UserRole::SUPER_ADMIN,
            UserRole::ADMIN,
        ];

        foreach ($roles as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $result = $service->evaluate($user);
            $this->assertSame(StudentEligibilityStatus::Denied, $result->status);
            $this->assertSame(StudentEligibilityReason::NotStudent, $result->reason);
        }

        $unknownRoleUser = User::factory()->create(['is_active' => true]);
        DB::table('users')->where('id', $unknownRoleUser->id)->update(['role' => 'unknown_role']);
        $unknownRoleUser->refresh();
        $result = $service->evaluate($unknownRoleUser);
        $this->assertSame(StudentEligibilityStatus::Denied, $result->status);
        $this->assertSame(StudentEligibilityReason::NotStudent, $result->reason);
    }

    public function test_inactive_student_is_denied(): void
    {
        $student = $this->createSyntheticStudent(['is_active' => false]);
        $result = app(StudentEligibilityService::class)->evaluate($student['user']);

        $this->assertSame(StudentEligibilityStatus::Denied, $result->status);
        $this->assertSame(StudentEligibilityReason::AccountInactive, $result->reason);
    }

    public function test_missing_or_inconsistent_student_profile_is_denied(): void
    {
        $service = app(StudentEligibilityService::class);

        $missing = User::factory()->create(['role' => UserRole::STUDENT, 'is_active' => true]);
        $missingResult = $service->evaluate($missing);
        $this->assertSame(StudentEligibilityStatus::Denied, $missingResult->status);
        $this->assertSame(StudentEligibilityReason::ProfileMissing, $missingResult->reason);

        $inconsistent = $this->createSyntheticStudent();
        $otherUser = User::factory()->create();
        DB::table('applications')
            ->where('id', $inconsistent['application']->id)
            ->update(['user_id' => $otherUser->id]);
        $inconsistentResult = $service->evaluate($inconsistent['user']);
        $this->assertSame(StudentEligibilityStatus::Denied, $inconsistentResult->status);
        $this->assertSame(StudentEligibilityReason::ProfileInconsistent, $inconsistentResult->reason);

        $unknownAcademicStatus = $this->createSyntheticStudent();
        DB::table('student_records')
            ->where('id', $unknownAcademicStatus['studentRecord']->id)
            ->update(['academic_status' => 'withdrawn']);
        $statusResult = $service->evaluate($unknownAcademicStatus['user']);
        $this->assertSame(StudentEligibilityStatus::Denied, $statusResult->status);
        $this->assertSame(StudentEligibilityReason::ProfileInconsistent, $statusResult->reason);
    }

    public function test_missing_matriculation_number_is_denied(): void
    {
        $student = $this->createSyntheticStudent();
        DB::table('student_records')
            ->where('id', $student['studentRecord']->id)
            ->update(['matric_number' => '   ']);
        $result = app(StudentEligibilityService::class)->evaluate($student['user']);

        $this->assertSame(StudentEligibilityStatus::Denied, $result->status);
        $this->assertSame(StudentEligibilityReason::MatriculationMissing, $result->reason);
    }
}
