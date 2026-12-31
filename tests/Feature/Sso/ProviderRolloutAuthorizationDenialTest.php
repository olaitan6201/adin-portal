<?php

namespace Tests\Feature\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Models\Cohort;
use App\Models\SsoAuditEvent;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Client;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\TestCase;

class ProviderRolloutAuthorizationDenialTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use RefreshDatabase;

    private const CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
    }

    public function test_disabled_application_denies_authorization_and_audits_reason(): void
    {
        config(['sso-rollout.applications.lms.enabled' => false]);
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $state = bin2hex(random_bytes(16));

        $approval = $this->beginAuthorization($student['user'], $client, $state);

        $approval->assertRedirect();
        $this->assertErrorRedirect($approval, self::CALLBACK, $state, 'access_denied');
        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
        $denial = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::AuthorizationDenied)
            ->sole();
        $this->assertSame(SsoAuditOutcome::Denied, $denial->outcome);
        $this->assertSame('application_not_enabled', $denial->reason);
        $this->assertSame($student['user']->getOidcSubject(), $denial->subject);
        $this->assertSame((string) $client->getKey(), $denial->client_id);
    }

    public function test_non_enabled_cohort_denies_authorization_and_audits_reason(): void
    {
        $student = $this->createSyntheticStudent();
        $otherCohort = Cohort::create([
            'academic_session_id' => $student['session']->id,
            'code' => 'SYN-OTHER',
            'name' => 'Synthetic Non-Enabled Cohort',
            'is_active' => true,
        ]);
        StudentRecord::query()->whereKey($student['studentRecord']->id)->update(['cohort_id' => $otherCohort->id]);
        $client = $this->createSsoClient(self::CALLBACK);
        $state = bin2hex(random_bytes(16));

        $approval = $this->beginAuthorization($student['user'], $client, $state);

        $approval->assertRedirect();
        $this->assertErrorRedirect($approval, self::CALLBACK, $state, 'access_denied');
        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
        $denial = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::AuthorizationDenied)
            ->sole();
        $this->assertSame('cohort_not_enabled', $denial->reason);
        $this->assertSame((string) $client->getKey(), $denial->client_id);
    }

    public function test_invalid_entry_destination_denies_authorization_before_code_issuance(): void
    {
        config(['sso-rollout.applications.lms.entry_url' => 'http://example.test/']);
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $state = bin2hex(random_bytes(16));

        $approval = $this->beginAuthorization($student['user'], $client, $state);

        $approval->assertRedirect();
        $this->assertErrorRedirect($approval, self::CALLBACK, $state, 'access_denied');
        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
        $denial = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::AuthorizationDenied)
            ->sole();
        $this->assertSame('entry_destination_invalid', $denial->reason);
    }

    public function test_disabling_rollout_while_consent_is_open_prevents_issuance(): void
    {
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $state = bin2hex(random_bytes(16));
        $consent = $this->beginAuthorization($student['user'], $client, $state);
        $consent->assertOk();

        config(['sso-rollout.applications.lms.enabled' => false]);
        $approval = $this->approveConsent($consent);

        $approval->assertRedirect();
        $this->assertErrorRedirect($approval, self::CALLBACK, $state, 'access_denied');
        $this->assertDatabaseCount('oauth_auth_codes', 0);
    }

    private function beginAuthorization(User $user, Client $client, string $state): TestResponse
    {
        $verifier = bin2hex(random_bytes(32));
        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $query = $this->authorizationQuery(
            $client,
            self::CALLBACK,
            $verifier,
            $state,
            bin2hex(random_bytes(16)),
        );

        return $this->get('/oauth/authorize?'.http_build_query($query));
    }

    private function assertErrorRedirect(
        TestResponse $response,
        string $redirectUri,
        string $state,
        string $error,
    ): void {
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith($redirectUri.'?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $callback);
        $this->assertSame($error, $callback['error'] ?? null);
        $this->assertSame($state, $callback['state'] ?? null);
        $this->assertArrayNotHasKey('code', $callback);
    }
}
