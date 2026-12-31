<?php

namespace Tests\Feature\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Models\SsoAuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class ProviderRolloutTokenAndUserInfoDenialTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use ObtainsOidcAuthorizationCode;
    use RefreshDatabase;

    private const CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
    }

    public function test_rollback_disabling_application_blocks_code_redemption_without_token(): void
    {
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($client, $student['user'], self::CALLBACK, $verifier);

        config(['sso-rollout.applications.lms.enabled' => false]);
        $redeem = $this->redeemCode($client, $code, $verifier, self::CALLBACK);

        $redeem->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        $this->assertArrayNotHasKey('access_token', $redeem->json());
        $this->assertArrayNotHasKey('id_token', $redeem->json());
        $this->assertSame(0, DB::table('oauth_access_tokens')->count());
    }

    public function test_rollback_disabling_application_blocks_existing_token_at_userinfo(): void
    {
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($client, $student['user'], self::CALLBACK, $verifier);
        $token = $this->redeemCode($client, $code, $verifier, self::CALLBACK);
        $token->assertOk();
        $accessToken = (string) $token->json('access_token');

        config(['sso-rollout.applications.lms.enabled' => false]);
        $this->app['auth']->forgetGuards();
        $violation = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->getJson('/oauth/userinfo');

        $violation->assertStatus(403)->assertJsonPath('error', 'access_denied');
        $denial = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::UserInfoDenied)
            ->sole();
        $this->assertSame('application_not_enabled', $denial->reason);
        $this->assertSame((string) $client->getKey(), $denial->client_id);
    }

    public function test_non_enabled_cohort_blocks_existing_token_at_userinfo(): void
    {
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($client, $student['user'], self::CALLBACK, $verifier);
        $token = $this->redeemCode($client, $code, $verifier, self::CALLBACK);
        $token->assertOk();
        $accessToken = (string) $token->json('access_token');

        DB::table('student_records')
            ->where('id', $student['studentRecord']->id)
            ->update(['cohort_id' => null]);
        $this->app['auth']->forgetGuards();
        $violation = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->getJson('/oauth/userinfo');

        $violation->assertStatus(403)->assertJsonPath('error', 'access_denied');
        $denial = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::UserInfoDenied)
            ->sole();
        $this->assertSame('cohort_not_enabled', $denial->reason);
    }

    public function test_rollback_disabling_application_blocks_existing_token_after_code_issued(): void
    {
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($client, $student['user'], self::CALLBACK, $verifier);
        $token = $this->redeemCode($client, $code, $verifier, self::CALLBACK);
        $token->assertOk();
        $accessToken = (string) $token->json('access_token');

        config(['sso-rollout.applications.lms.entry_url' => 'https://lms.example.test/?token=synthetic']);
        $this->app['auth']->forgetGuards();
        $violation = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->getJson('/oauth/userinfo');

        $violation->assertStatus(403)->assertJsonPath('error', 'access_denied');
        $denial = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::UserInfoDenied)
            ->sole();
        $this->assertSame('entry_destination_invalid', $denial->reason);
    }
}
