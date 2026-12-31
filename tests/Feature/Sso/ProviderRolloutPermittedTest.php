<?php

namespace Tests\Feature\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Models\SsoAuditEvent;
use App\Services\Sso\LocalClientRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class ProviderRolloutPermittedTest extends TestCase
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

    public function test_permitted_synthetic_student_completes_lms_rollout_flow(): void
    {
        $registration = app(LocalClientRegistrar::class)->provision('lms');
        $client = $registration->client;
        $client->plainSecret = $registration->plainSecret;
        $student = $this->createSyntheticStudent();
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode(
            $client,
            $student['user'],
            self::CALLBACK,
            $verifier,
        );

        $token = $this->redeemCode($client, $code, $verifier, self::CALLBACK);
        $token->assertOk()->assertJsonStructure(['access_token', 'id_token', 'expires_in']);
        $this->assertArrayNotHasKey('refresh_token', $token->json());

        $this->app['auth']->forgetGuards();
        $userinfo = $this->withHeader('Authorization', 'Bearer '.$token->json('access_token'))
            ->getJson('/oauth/userinfo');
        $userinfo->assertOk()->assertJsonPath('sub', $student['user']->getOidcSubject());
        $this->assertArrayNotHasKey('email', $userinfo->json());
        $this->assertArrayNotHasKey('name', $userinfo->json());

        $this->assertTrue(SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::AuthorizationIssued)
            ->where('client_id', (string) $client->getKey())
            ->exists());
        $this->assertTrue(SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::TokenExchanged)
            ->where('client_id', (string) $client->getKey())
            ->exists());
        $this->assertTrue(SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::UserInfoAccessed)
            ->where('client_id', (string) $client->getKey())
            ->exists());
    }
}
