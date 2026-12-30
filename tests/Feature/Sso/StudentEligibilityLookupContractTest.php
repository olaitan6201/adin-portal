<?php

namespace Tests\Feature\Sso;

use App\Enums\Sso\StudentEligibilityReason;
use App\Enums\Sso\StudentEligibilityStatus;
use App\Services\Sso\StudentEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\TestCase;

class StudentEligibilityLookupContractTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use RefreshDatabase;

    public function test_zero_and_multiple_course_rows_resolve_one_student_identity(): void
    {
        $student = $this->createSyntheticStudent();
        $service = app(StudentEligibilityService::class);

        $zeroRows = $service->evaluate($student['user']);
        $this->assertSame(StudentEligibilityStatus::Eligible, $zeroRows->status);
        $this->assertNotNull($zeroRows->identity);

        $this->registerSyntheticCourse($student['studentRecord'], 'CSC101');
        $this->registerSyntheticCourse($student['studentRecord'], 'CSC102');
        $this->assertSame(2, DB::table('course_registrations')->count());

        $multipleRows = $service->evaluate($student['user']);
        $this->assertSame(StudentEligibilityStatus::Eligible, $multipleRows->status);
        $this->assertSame($zeroRows->identity?->userId, $multipleRows->identity?->userId);
        $this->assertSame($zeroRows->identity?->studentRecordId, $multipleRows->identity?->studentRecordId);
    }

    public function test_lookup_is_bounded_single_query_read_only_and_immediately_fresh(): void
    {
        $student = $this->createSyntheticStudent();
        $student['user']->refresh();
        $service = app(StudentEligibilityService::class);

        $before = $this->sourceSnapshots($student);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $startedAt = hrtime(true);
        $result = $service->evaluate($student['user']);
        $elapsedMilliseconds = (hrtime(true) - $startedAt) / 1_000_000;
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertTrue($result->isEligible());
        $this->assertCount(1, $queries);
        $this->assertStringStartsWith('select ', strtolower(ltrim((string) $queries[0]['query'])));
        $this->assertLessThan(1000.0, $elapsedMilliseconds);
        $this->assertSame($before, $this->sourceSnapshots($student));

        DB::table('applications')
            ->where('id', $student['application']->id)
            ->update(['status' => 'accepted', 'cleared_at' => null]);
        DB::table('clearance_records')
            ->where('id', $student['clearance']->id)
            ->update(['cleared_at' => null]);
        $denied = $service->evaluate($student['user']);
        $this->assertSame(StudentEligibilityStatus::Denied, $denied->status);
        $this->assertSame(StudentEligibilityReason::ClearanceIncomplete, $denied->reason);

        DB::table('applications')
            ->where('id', $student['application']->id)
            ->update(['status' => 'cleared', 'cleared_at' => now()]);
        DB::table('clearance_records')
            ->where('id', $student['clearance']->id)
            ->update(['cleared_at' => now()]);
        $this->assertTrue($service->evaluate($student['user'])->isEligible());

        DB::table('student_records')
            ->where('id', $student['studentRecord']->id)
            ->update(['academic_status' => 'withdrawn']);
        $profileDenied = $service->evaluate($student['user']);
        $this->assertSame(StudentEligibilityReason::ProfileInconsistent, $profileDenied->reason);

        DB::table('student_records')
            ->where('id', $student['studentRecord']->id)
            ->update(['academic_status' => 'active']);
        DB::table('users')
            ->where('id', $student['user']->id)
            ->update(['is_active' => false]);
        $student['user']->refresh();
        $inactive = $service->evaluate($student['user']);
        $this->assertSame(StudentEligibilityReason::AccountInactive, $inactive->reason);
    }

    private function sourceSnapshots(array $student): array
    {
        return [
            'user' => (array) DB::table('users')->where('id', $student['user']->id)->first(),
            'application' => (array) DB::table('applications')->where('id', $student['application']->id)->first(),
            'student_record' => (array) DB::table('student_records')->where('id', $student['studentRecord']->id)->first(),
            'clearance' => (array) DB::table('clearance_records')->where('id', $student['clearance']->id)->first(),
        ];
    }
}
