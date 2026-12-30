<?php

namespace Tests\Feature\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Models\SsoAuditEvent;
use App\Models\User;
use App\Services\Sso\LocalClientRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class ProviderAuditCorrelationTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use ObtainsOidcAuthorizationCode;
    use RefreshDatabase;

    private const CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    private string $ssoLogPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
        $this->ssoLogPath = sys_get_temp_dir().'/adin-sso-audit-'.bin2hex(random_bytes(6)).'.log';
        config([
            'logging.channels.sso' => [
                'driver' => 'single',
                'path' => $this->ssoLogPath,
                'level' => 'info',
                'replace_placeholders' => false,
            ],
        ]);
        Log::forgetChannel('sso');
        Route::middleware('web')->get('/_audit/login/{user}', function (User $user) {
            Auth::guard('web')->login($user);

            return response('logged');
        });
        Route::middleware('web')->get('/_audit/logout', function () {
            Auth::guard('web')->logout();

            return response('logged_out');
        });
    }

    protected function tearDown(): void
    {
        if (file_exists($this->ssoLogPath)) {
            unlink($this->ssoLogPath);
        }
        parent::tearDown();
    }

    public function test_success_flow_emits_redacted_correlated_events_and_health_signals(): void
    {
        $student = $this->createSyntheticStudent();
        $user = $student['user'];
        $registration = app(LocalClientRegistrar::class)->provision('lms');
        $client = $registration->client;
        $client->plainSecret = $registration->plainSecret;
        $correlation = 'syn-corr-audit-0001';

        $this->withHeader('X-Correlation-ID', $correlation);
        $this->get('/_audit/login/'.$user->getKey())->assertOk();
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($client, $user, self::CALLBACK, $verifier);
        $tokenResponse = $this->redeemCode($client, $code, $verifier, self::CALLBACK);
        $tokenResponse->assertOk()->assertJsonStructure(['access_token', 'id_token']);
        $accessToken = (string) $tokenResponse->json('access_token');
        $idToken = (string) $tokenResponse->json('id_token');

        $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->getJson('/oauth/userinfo')
            ->assertOk()
            ->assertJsonPath('sub', $user->getOidcSubject());
        $this->actingAs($user, 'web');
        $this->get('/_audit/logout')->assertOk();

        $events = SsoAuditEvent::query()->get();
        foreach ([
            SsoAuditEventType::Login,
            SsoAuditEventType::ConfigurationChanged,
            SsoAuditEventType::AuthorizationIssued,
            SsoAuditEventType::TokenExchanged,
            SsoAuditEventType::UserInfoAccessed,
            SsoAuditEventType::Logout,
        ] as $type) {
            $this->assertTrue(
                $events->contains(fn (SsoAuditEvent $event): bool => $event->event === $type),
                'Missing audit event: '.$type->value
            );
        }

        $correlatedTypes = [
            SsoAuditEventType::Login,
            SsoAuditEventType::AuthorizationIssued,
            SsoAuditEventType::TokenExchanged,
            SsoAuditEventType::UserInfoAccessed,
            SsoAuditEventType::Logout,
        ];
        foreach ($events->whereIn('event', $correlatedTypes) as $event) {
            $this->assertSame($correlation, $event->correlation_id);
            $this->assertSame(SsoAuditOutcome::Success, $event->outcome);
        }

        $configuration = $events->firstWhere('event', SsoAuditEventType::ConfigurationChanged);
        $this->assertNotNull($configuration);
        $this->assertSame(SsoAuditOutcome::Changed, $configuration->outcome);
        $this->assertSame('client_registered', $configuration->reason);
        $this->assertSame((string) $client->getKey(), $configuration->client_id);
        $this->assertNotEmpty($configuration->correlation_id);
        $this->assertSame(['client_key' => 'lms', 'created' => true], $configuration->metadata);

        $rawAudit = $events->toJson();
        $log = (string) file_get_contents($this->ssoLogPath);
        foreach ([$code, $accessToken, $idToken, (string) $client->plainSecret, $user->email, $user->name] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $rawAudit);
            $this->assertStringNotContainsString($forbidden, $log);
        }
        $this->assertStringContainsString('authorization_issued', $log);
        $this->assertStringContainsString($correlation, $log);

        $exitCode = Artisan::call('sso:operations:status', ['--json' => true]);
        $snapshot = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(0, $exitCode);
        $this->assertSame('ok', $snapshot['status']);
        $this->assertSame('ready', $snapshot['signing_key']);
        $this->assertSame('sso-log', $snapshot['alert_route']);
        $this->assertSame('E-Portal operations on-call', $snapshot['responsible_responder']);
        $this->assertSame([], $snapshot['alerts']);
        $this->assertGreaterThanOrEqual(1, $snapshot['signals']['authorization_issued']);
        $this->assertGreaterThanOrEqual(1, $snapshot['signals']['token_exchanged']);
        $this->assertGreaterThanOrEqual(1, $snapshot['signals']['userinfo_accessed']);
        $this->assertGreaterThanOrEqual(1, $snapshot['signals']['logouts']);
        $this->assertGreaterThanOrEqual(1, $snapshot['signals']['configuration_changes']);
    }
}
