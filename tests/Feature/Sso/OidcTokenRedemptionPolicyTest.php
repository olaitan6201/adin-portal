<?php

namespace Tests\Feature\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Models\SsoAuditEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;

class OidcTokenRedemptionPolicyTest extends PortalTestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use ObtainsOidcAuthorizationCode;

    private string $redirectUri = 'http://localhost:8000/integrations/oidc/callback';

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
    }

    public function test_eligibility_loss_after_code_issuance_denies_redemption_and_consumes_code(): void
    {
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient($this->redirectUri);
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($client, $student['user'], $this->redirectUri, $verifier);

        DB::table('users')->where('id', $student['user']->id)->update(['is_active' => false]);

        $denied = $this->redeemCode($client, $code, $verifier, $this->redirectUri);
        $denied->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        $this->assertArrayNotHasKey('access_token', $denied->json());
        $this->assertSame(0, DB::table('oauth_access_tokens')->count());

        $replay = $this->redeemCode($client, $code, $verifier, $this->redirectUri);
        $replay->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        $this->assertSame(0, DB::table('oauth_access_tokens')->count());
    }

    public function test_unavailable_eligibility_source_denies_redemption_with_503(): void
    {
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient($this->redirectUri);
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($client, $student['user'], $this->redirectUri, $verifier);

        Schema::rename('clearance_records', 'clearance_records_unavailable');
        try {
            $response = $this->redeemCode($client, $code, $verifier, $this->redirectUri);
        } finally {
            Schema::rename('clearance_records_unavailable', 'clearance_records');
        }

        $response->assertStatus(503)->assertJsonPath('error', 'temporarily_unavailable');
        $this->assertArrayNotHasKey('access_token', $response->json());
        $this->assertSame(0, DB::table('oauth_access_tokens')->count());

        $replay = $this->redeemCode($client, $code, $verifier, $this->redirectUri);
        $replay->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
    }

    public function test_token_endpoint_rejects_refresh_and_client_credentials_grants(): void
    {
        $client = $this->createSsoClient($this->redirectUri);
        $credentials = [
            'client_id' => $client->getKey(),
            'client_secret' => $client->plainSecret,
        ];

        $refresh = $this->post('/oauth/token', array_merge($credentials, [
            'grant_type' => 'refresh_token',
            'refresh_token' => 'synthetic-unused-refresh-token',
        ]), ['Accept' => 'application/json']);
        $refresh->assertStatus(400)->assertJsonPath('error', 'unsupported_grant_type');

        $clientCredentials = $this->post('/oauth/token', array_merge($credentials, [
            'grant_type' => 'client_credentials',
        ]), ['Accept' => 'application/json']);
        $clientCredentials->assertStatus(400)->assertJsonPath('error', 'unsupported_grant_type');
    }

    public function test_authorization_rejects_offline_access_scope(): void
    {
        $student = $this->createSyntheticStudent();
        $user = $student['user'];
        $client = $this->createSsoClient($this->redirectUri);
        $verifier = bin2hex(random_bytes(32));
        $query = $this->authorizationQuery(
            $client,
            $this->redirectUri,
            $verifier,
            bin2hex(random_bytes(16)),
            bin2hex(random_bytes(16)),
            'openid offline_access',
        );

        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $response = $this->get('/oauth/authorize?'.http_build_query($query));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $callback);
        $this->assertSame('invalid_scope', $callback['error'] ?? null);
        $this->assertArrayNotHasKey('code', $callback);
    }

    public function test_userinfo_requires_current_student_eligibility(): void
    {
        $student = $this->createSyntheticStudent();
        $user = $student['user'];
        $client = $this->createSsoClient($this->redirectUri);
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($client, $user, $this->redirectUri, $verifier);
        $tokenResponse = $this->redeemCode($client, $code, $verifier, $this->redirectUri);
        $tokenResponse->assertOk();
        $accessToken = (string) $tokenResponse->json('access_token');

        DB::table('users')->where('id', $user->id)->update(['is_active' => false]);
        $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->get('/oauth/userinfo')
            ->assertStatus(403)
            ->assertJsonPath('error', 'access_denied');

        DB::table('users')->where('id', $user->id)->update(['is_active' => true]);
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->get('/oauth/userinfo')
            ->assertOk()
            ->assertExactJson(['sub' => $user->getOidcSubject()]);

        Schema::rename('clearance_records', 'clearance_records_unavailable');
        try {
            $unavailable = $this->withHeader('Authorization', 'Bearer '.$accessToken)
                ->get('/oauth/userinfo');
        } finally {
            Schema::rename('clearance_records_unavailable', 'clearance_records');
        }
        $unavailable->assertServiceUnavailable()->assertJsonPath('error', 'temporarily_unavailable');

        $denials = SsoAuditEvent::where('event', SsoAuditEventType::UserInfoDenied)->get();
        $this->assertCount(2, $denials);
        $this->assertSame('eligibility_denied', $denials->sole('outcome', SsoAuditOutcome::Denied)->reason);
        $this->assertSame('eligibility_source_unavailable', $denials->sole('outcome', SsoAuditOutcome::Unavailable)->reason);
        $access = SsoAuditEvent::where('event', SsoAuditEventType::UserInfoAccessed)->sole();
        $this->assertSame($user->getOidcSubject(), $access->subject);
        $this->assertSame(['scope_count' => 1], $access->metadata);
    }
}
