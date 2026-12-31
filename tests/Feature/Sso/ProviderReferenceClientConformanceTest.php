<?php

namespace Tests\Feature\Sso;

use App\Enums\UserRole;
use App\Models\User;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class ProviderReferenceClientConformanceTest extends TestCase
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

    public function test_reference_client_completes_code_flow_with_independent_jwks_verification(): void
    {
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));

        $this->seedFreshAuthentication($student['user']);
        $this->actingAs($student['user'], 'web');
        $query = $this->authorizationQuery($client, self::CALLBACK, $verifier, $state, $nonce);
        $consent = $this->get('/oauth/authorize?'.http_build_query($query));
        $consent->assertOk();
        $approval = $this->approveConsent($consent);
        $approval->assertRedirect();

        parse_str((string) parse_url((string) $approval->headers->get('Location'), PHP_URL_QUERY), $callback);
        $this->assertSame($state, $callback['state'] ?? null);
        $this->assertNotEmpty($callback['code'] ?? null);

        $tokenResponse = $this->redeemCode($client, (string) $callback['code'], $verifier, self::CALLBACK);
        $tokenResponse->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['access_token', 'id_token', 'expires_in']);
        $this->assertArrayNotHasKey('refresh_token', $tokenResponse->json());

        $discovery = $this->getJson('/.well-known/openid-configuration');
        $discovery->assertOk()
            ->assertJsonPath('issuer', rtrim((string) config('oidc-server.issuer'), '/'))
            ->assertJsonPath('jwks_uri', rtrim((string) config('oidc-server.issuer'), '/').'/.well-known/jwks.json');

        $keySet = JWK::parseKeySet($this->getJson('/.well-known/jwks.json')->json(), 'RS256');
        $signingKey = reset($keySet);
        $this->assertInstanceOf(Key::class, $signingKey);
        $claims = (array) JWT::decode((string) $tokenResponse->json('id_token'), $signingKey);
        $claimNames = array_keys($claims);
        sort($claimNames);

        $this->assertSame(['aud', 'auth_time', 'exp', 'iat', 'iss', 'nonce', 'sub'], $claimNames);
        $this->assertSame($discovery->json('issuer'), $claims['iss']);
        $this->assertSame((string) $client->getKey(), $claims['aud']);
        $this->assertIsInt($claims['iat']);
        $this->assertIsInt($claims['exp']);
        $this->assertIsInt($claims['auth_time']);
        $this->assertSame($nonce, $claims['nonce']);
        $this->assertSame($student['user']->getOidcSubject(), $claims['sub']);
        $this->assertMatchesRegularExpression('/\Aadin-u-[a-f0-9]{64}\z/', $claims['sub']);

        $this->withHeader('Authorization', 'Bearer '.$tokenResponse->json('access_token'))
            ->get('/oauth/userinfo')
            ->assertOk()
            ->assertExactJson(['sub' => $student['user']->getOidcSubject()]);
    }

    public function test_reference_client_rejects_invalid_pkce_replayed_code_and_missing_bearer(): void
    {
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($client, $student['user'], self::CALLBACK, $verifier);

        $badPkce = $this->redeemCode($client, $code, bin2hex(random_bytes(32)), self::CALLBACK);
        $badPkce->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        $this->assertArrayNotHasKey('access_token', $badPkce->json());

        $success = $this->redeemCode($client, $code, $verifier, self::CALLBACK);
        $success->assertOk();
        $replay = $this->redeemCode($client, $code, $verifier, self::CALLBACK);
        $replay->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        $this->assertArrayNotHasKey('access_token', $replay->json());

        $this->getJson('/oauth/userinfo')->assertStatus(401);
    }

    public function test_reference_client_receives_controlled_denial_and_unavailable_outcomes(): void
    {
        $client = $this->createSsoClient(self::CALLBACK);
        $staff = User::factory()->create(['role' => UserRole::REGISTRY, 'is_active' => true]);
        $verifier = bin2hex(random_bytes(32));
        $state = bin2hex(random_bytes(16));

        $this->seedFreshAuthentication($staff);
        $this->actingAs($staff, 'web');
        $query = $this->authorizationQuery($client, self::CALLBACK, $verifier, $state, bin2hex(random_bytes(16)));
        $denied = $this->get('/oauth/authorize?'.http_build_query($query));
        $denied->assertRedirect();
        parse_str((string) parse_url((string) $denied->headers->get('Location'), PHP_URL_QUERY), $callback);
        $this->assertSame('access_denied', $callback['error'] ?? null);
        $this->assertSame($state, $callback['state'] ?? null);
        $this->assertArrayNotHasKey('code', $callback);

        $student = $this->createSyntheticStudent();
        $code = $this->obtainAuthorizationCode($client, $student['user'], self::CALLBACK, $verifier);
        Schema::rename('clearance_records', 'clearance_records_unavailable');
        try {
            $unavailable = $this->redeemCode($client, $code, $verifier, self::CALLBACK);
        } finally {
            Schema::rename('clearance_records_unavailable', 'clearance_records');
        }

        $unavailable->assertStatus(503)->assertJsonPath('error', 'temporarily_unavailable');
        $this->assertArrayNotHasKey('access_token', $unavailable->json());
        $this->assertSame(0, DB::table('oauth_access_tokens')->count());
    }
}
