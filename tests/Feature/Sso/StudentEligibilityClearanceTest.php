<?php

namespace Tests\Feature\Sso;

use App\Enums\ApplicationStatus;
use App\Enums\Sso\StudentEligibilityReason;
use App\Enums\Sso\StudentEligibilityStatus;
use App\Services\Sso\StudentEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\TestCase;

class StudentEligibilityClearanceTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use RefreshDatabase;

    public function test_uncleared_application_is_denied_as_incomplete(): void
    {
        $student = $this->createSyntheticStudent(
            applicationAttributes: [
                'status' => ApplicationStatus::ACCEPTED,
                'cleared_at' => null,
            ],
            withClearance: false,
        );
        $result = app(StudentEligibilityService::class)->evaluate($student['user']);

        $this->assertSame(StudentEligibilityStatus::Denied, $result->status);
        $this->assertSame(StudentEligibilityReason::ClearanceIncomplete, $result->reason);
    }

    public function test_missing_clearance_record_conflicts_with_cleared_application(): void
    {
        $student = $this->createSyntheticStudent(withClearance: false);
        $result = app(StudentEligibilityService::class)->evaluate($student['user']);

        $this->assertSame(StudentEligibilityStatus::Denied, $result->status);
        $this->assertSame(StudentEligibilityReason::ClearanceConflicting, $result->reason);
    }

    public function test_missing_clearance_timestamp_conflicts_with_cleared_status(): void
    {
        $student = $this->createSyntheticStudent(
            clearanceAttributes: ['cleared_at' => null],
        );
        $result = app(StudentEligibilityService::class)->evaluate($student['user']);

        $this->assertSame(StudentEligibilityStatus::Denied, $result->status);
        $this->assertSame(StudentEligibilityReason::ClearanceConflicting, $result->reason);
    }

    public function test_clearance_record_without_cleared_application_conflicts(): void
    {
        $student = $this->createSyntheticStudent(
            applicationAttributes: [
                'status' => ApplicationStatus::ACCEPTED,
                'cleared_at' => null,
            ],
        );
        $result = app(StudentEligibilityService::class)->evaluate($student['user']);

        $this->assertSame(StudentEligibilityStatus::Denied, $result->status);
        $this->assertSame(StudentEligibilityReason::ClearanceConflicting, $result->reason);
    }

    public function test_unknown_application_status_is_never_eligible(): void
    {
        $student = $this->createSyntheticStudent();
        DB::table('applications')
            ->where('id', $student['application']->id)
            ->update(['status' => 'unrecognized_status']);
        $result = app(StudentEligibilityService::class)->evaluate($student['user']);

        $this->assertSame(StudentEligibilityStatus::Denied, $result->status);
        $this->assertSame(StudentEligibilityReason::ClearanceConflicting, $result->reason);
    }

    public function test_unavailable_eligibility_source_returns_temporary_unavailable(): void
    {
        $student = $this->createSyntheticStudent();
        Schema::rename('clearance_records', 'clearance_records_unavailable');

        try {
            $result = app(StudentEligibilityService::class)->evaluate($student['user']);
        } finally {
            Schema::rename('clearance_records_unavailable', 'clearance_records');
        }

        $this->assertSame(StudentEligibilityStatus::TemporaryUnavailable, $result->status);
        $this->assertNull($result->identity);
        $this->assertNull($result->reason);
    }
}
