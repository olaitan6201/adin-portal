<?php

namespace Tests\Feature\Sso;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\TestCase;

class ProviderRolloutDashboardTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use RefreshDatabase;

    private const ENTRY = 'https://lms.example.test/';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'sso-rollout.applications.lms.enabled' => true,
            'sso-rollout.applications.lms.cohort_ids' => [$this->syntheticRolloutCohort()->id],
            'sso-rollout.applications.lms.entry_url' => self::ENTRY,
        ]);
    }

    public function test_an_eligible_student_sees_only_the_configured_lms_entry_until_rollback(): void
    {
        $student = $this->createSyntheticStudent();
        $this->actingAs($student['user']);

        $this->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('href="'.self::ENTRY.'"', false)
            ->assertSeeText('Open Adin LMS')
            ->assertDontSeeText('Adin E-Library');

        config(['sso-rollout.applications.lms.enabled' => false]);
        $this->assertDashboardWithoutLinks();
    }

    public function test_cohort_membership_is_read_from_the_student_record_not_request_input(): void
    {
        $student = $this->createSyntheticStudent(studentAttributes: ['cohort_id' => null]);
        $this->actingAs($student['user']);

        $this->get(route('student.dashboard', ['cohort_id' => $student['cohort']->id]))
            ->assertOk()
            ->assertDontSeeText('Learning Platforms')
            ->assertDontSee(self::ENTRY);
    }

    public function test_excluded_cohorts_and_invalid_destinations_leave_the_dashboard_available(): void
    {
        $student = $this->createSyntheticStudent();
        $this->actingAs($student['user']);
        config(['sso-rollout.applications.lms.cohort_ids' => [$student['cohort']->id + 1]]);
        $this->assertDashboardWithoutLinks();

        config([
            'sso-rollout.applications.lms.cohort_ids' => [$student['cohort']->id],
            'sso-rollout.applications.lms.entry_url' => self::ENTRY.'?invalid=1',
        ]);
        $this->assertDashboardWithoutLinks();
    }

    public function test_rollout_does_not_entitle_an_ineligible_student_to_the_dashboard(): void
    {
        $student = $this->createSyntheticStudent(withClearance: false);

        $this->actingAs($student['user'])->get(route('student.dashboard'))
            ->assertRedirect(route('login'))
            ->assertDontSee(self::ENTRY);
    }

    private function assertDashboardWithoutLinks(): void
    {
        $this->get(route('student.dashboard'))
            ->assertOk()
            ->assertSeeText('Semester Course Registration')
            ->assertDontSeeText('Learning Platforms')
            ->assertDontSee(self::ENTRY);
    }
}
