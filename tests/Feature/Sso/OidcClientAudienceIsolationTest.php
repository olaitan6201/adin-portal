<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Services\TokenVerifier;
use App\Services\Sso\LocalClientRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class OidcClientAudienceIsolationTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use ObtainsOidcAuthorizationCode;
    use RefreshDatabase;

    private const CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    private const LIBRARY_CALLBACK = 'https://library.example.test/integrations/oidc/callback';

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
    }

    public function test_wrong_secret_and_other_client_cannot_redeem_lms_code(): void
    {
        $student = $this->createSyntheticStudent();
        $registration = app(LocalClientRegistrar::class)->provision('lms');
        $lmsClient = $registration->client;
        $libraryClient = $this->createSsoClient(self::LIBRARY_CALLBACK, 'Synthetic Library Reference Client');
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($lmsClient, $student['user'], self::CALLBACK, $verifier);

        $wrongSecret = $this->post('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => (string) $lmsClient->getKey(),
            'client_secret' => 'synthetic-wrong-secret',
            'code' => $code,
            'redirect_uri' => self::CALLBACK,
            'code_verifier' => $verifier,
        ], ['Accept' => 'application/json']);
        $wrongSecret->assertStatus(401)->assertJsonPath('error', 'invalid_client');

        $crossClient = $this->post('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => (string) $libraryClient->getKey(),
            'client_secret' => $libraryClient->plainSecret,
            'code' => $code,
            'redirect_uri' => self::CALLBACK,
            'code_verifier' => $verifier,
        ], ['Accept' => 'application/json']);
        $crossClient->assertStatus(400)->assertJsonPath('error', 'invalid_request');
        $this->assertArrayNotHasKey('access_token', $crossClient->json());
        $this->assertSame(0, DB::table('oauth_access_tokens')->count());

        $lmsClient->plainSecret = $registration->plainSecret;
        $tokenResponse = $this->redeemCode($lmsClient, $code, $verifier, self::CALLBACK);
        $tokenResponse->assertOk()->assertJsonStructure(['access_token', 'id_token', 'expires_in']);
        $claims = app(TokenVerifier::class)->signedJwt((string) $tokenResponse->json('id_token'))->claims();
        $this->assertSame([(string) $lmsClient->getKey()], (array) $claims->get('aud'));
    }

    public function test_lms_client_receives_only_lms_audience(): void
    {
        $registration = app(LocalClientRegistrar::class)->provision('lms');
        $lmsClient = $registration->client;
        $lmsClient->plainSecret = $registration->plainSecret;
        $libraryClient = $this->createSsoClient(self::LIBRARY_CALLBACK, 'Synthetic Library Reference Client');
        $student = $this->createSyntheticStudent();
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($lmsClient, $student['user'], self::CALLBACK, $verifier);
        $tokenResponse = $this->redeemCode($lmsClient, $code, $verifier, self::CALLBACK);

        $tokenResponse->assertOk();
        $claims = app(TokenVerifier::class)->signedJwt((string) $tokenResponse->json('id_token'))->claims();
        $audience = (array) $claims->get('aud');

        $this->assertSame([(string) $lmsClient->getKey()], $audience);
        $this->assertNotContains((string) $libraryClient->getKey(), $audience);
        $this->assertArrayNotHasKey('refresh_token', $tokenResponse->json());
    }

    public function test_reference_client_receives_only_its_own_audience(): void
    {
        $registration = app(LocalClientRegistrar::class)->provision('lms');
        $lmsClientId = (string) $registration->client->getKey();
        $libraryClient = $this->createSsoClient(self::LIBRARY_CALLBACK, 'Synthetic Library Reference Client');
        $student = $this->createSyntheticStudent();
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($libraryClient, $student['user'], self::LIBRARY_CALLBACK, $verifier);
        $tokenResponse = $this->redeemCode($libraryClient, $code, $verifier, self::LIBRARY_CALLBACK);

        $tokenResponse->assertOk();
        $claims = app(TokenVerifier::class)->signedJwt((string) $tokenResponse->json('id_token'))->claims();
        $audience = (array) $claims->get('aud');

        $this->assertSame([(string) $libraryClient->getKey()], $audience);
        $this->assertNotContains($lmsClientId, $audience);
        $this->assertArrayNotHasKey('refresh_token', $tokenResponse->json());
    }
}
