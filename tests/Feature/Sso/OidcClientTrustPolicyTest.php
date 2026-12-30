<?php

namespace Tests\Feature\Sso;

use App\Services\Sso\LocalClientRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\TestCase;

class OidcClientTrustPolicyTest extends TestCase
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

    public function test_unregistered_or_mismatched_redirect_uris_are_rejected_without_issuing_codes(): void
    {
        $student = $this->createSyntheticStudent();
        $registration = app(LocalClientRegistrar::class)->provision('lms');
        $client = $registration->client;
        $verifier = bin2hex(random_bytes(32));
        $state = bin2hex(random_bytes(16));

        $this->seedFreshAuthentication($student['user']);
        $this->actingAs($student['user'], 'web');

        $invalidCallbacks = [
            self::CALLBACK.'/extra',
            self::CALLBACK.'?next=/',
            'https://library.example.test/integrations/oidc/callback',
            'http://localhost:8000',
            'http://localhost:8000/integrations/oidc/callback/../callback',
        ];

        foreach ($invalidCallbacks as $callback) {
            $query = $this->authorizationQuery(
                $client,
                $callback,
                $verifier,
                $state,
                bin2hex(random_bytes(16)),
            );
            $response = $this->get('/oauth/authorize?'.http_build_query($query), ['Accept' => 'application/json']);

            $response->assertStatus(401);
            $this->assertSame('invalid_client', $response->json('error'));
            $this->assertArrayNotHasKey('code', $response->json());
            $this->assertArrayNotHasKey('id_token', $response->json());
        }

        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
    }

    public function test_browser_authorization_redirect_carries_only_code_and_state(): void
    {
        $student = $this->createSyntheticStudent();
        $registration = app(LocalClientRegistrar::class)->provision('lms');
        $client = $registration->client;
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
        $location = (string) $approval->headers->get('Location');
        $this->assertStringStartsWith(self::CALLBACK.'?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $callbackQuery);
        $keys = array_keys($callbackQuery);
        sort($keys);

        $this->assertSame(['code', 'state'], $keys);
        $this->assertNotEmpty($callbackQuery['code']);
        $this->assertSame($state, $callbackQuery['state']);
        $this->assertArrayNotHasKey('id_token', $callbackQuery);
        $this->assertArrayNotHasKey('access_token', $callbackQuery);
        $this->assertStringNotContainsString('id_token', $location);
        $this->assertStringNotContainsString('id_token', (string) $approval->getContent());
    }
}
