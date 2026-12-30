<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Models\OidcClient;
use App\Services\Sso\LocalClientRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class ProviderLibraryNegativeConformanceTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use ObtainsOidcAuthorizationCode;
    use RefreshDatabase;

    private const LMS_CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    private const LIBRARY_CALLBACK = 'https://library.example.test/integrations/oidc/callback';

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
    }

    public function test_planned_library_local_registration_is_rejected_without_side_effects(): void
    {
        $path = sys_get_temp_dir().'/adin-library-negative-'.bin2hex(random_bytes(6));
        try {
            $exitCode = Artisan::call('sso:client:local', [
                'key' => 'elibrary',
                '--credential-file' => $path,
            ]);
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }

        $this->assertNotSame(0, $exitCode);
        $this->assertSame(0, OidcClient::query()->count());
        $this->assertFileDoesNotExist($path);
    }

    public function test_unregistered_library_callback_is_rejected_for_registered_lms_client(): void
    {
        $student = $this->createSyntheticStudent();
        $client = app(LocalClientRegistrar::class)->provision('lms')->client;
        $this->seedFreshAuthentication($student['user']);
        $this->actingAs($student['user'], 'web');
        $query = $this->authorizationQuery(
            $client,
            self::LIBRARY_CALLBACK,
            bin2hex(random_bytes(32)),
            bin2hex(random_bytes(16)),
            bin2hex(random_bytes(16)),
        );

        $response = $this->get('/oauth/authorize?'.http_build_query($query), ['Accept' => 'application/json']);

        $response->assertStatus(401)->assertJsonPath('error', 'invalid_client');
        $this->assertArrayNotHasKey('code', $response->json());
        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
    }

    public function test_isolated_library_reference_client_cannot_cross_redeem_or_share_lms_audience(): void
    {
        config(['sso-clients.local.elibrary' => [
            'enabled' => true,
            'template_only' => false,
            'name' => 'Synthetic Negative Library Reference Client',
            'confidential' => true,
            'redirect_uris' => [self::LIBRARY_CALLBACK],
            'post_logout_redirect_uris' => [],
            'grant_types' => ['authorization_code'],
            'scopes' => ['openid'],
        ]]);
        $registrar = app(LocalClientRegistrar::class);
        $lms = $registrar->provision('lms');
        $library = $registrar->provision('elibrary');
        $this->assertNotSame((string) $lms->client->getKey(), (string) $library->client->getKey());

        $student = $this->createSyntheticStudent();
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode(
            $library->client,
            $student['user'],
            self::LIBRARY_CALLBACK,
            $verifier,
        );

        $lmsCrossRedeem = $this->redeemCode($lms->client, $code, $verifier, self::LMS_CALLBACK);
        $lmsCrossRedeem->assertStatus(400)->assertJsonPath('error', 'invalid_request');
        $this->assertArrayNotHasKey('access_token', $lmsCrossRedeem->json());

        $library->client->plainSecret = $library->plainSecret;
        $tokenResponse = $this->redeemCode($library->client, $code, $verifier, self::LIBRARY_CALLBACK);
        $tokenResponse->assertOk();
        $idToken = (string) $tokenResponse->json('id_token');
        $payload = json_decode((string) base64_decode(strtr(explode('.', $idToken)[1], '-_', '+/')), true);
        $this->assertSame([(string) $library->client->getKey()], (array) ($payload['aud'] ?? []));
        $this->assertNotContains((string) $lms->client->getKey(), (array) ($payload['aud'] ?? []));
    }
}
