<?php

namespace Tests\Feature\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Enums\Sso\StudentEligibilityStatus;
use App\Enums\UserRole;
use App\Models\SsoAuditEvent;
use App\Models\User;
use App\Services\Sso\StudentEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class ProviderDependencyFailureAuditTest extends TestCase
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
        config([
            'sso-operations.eligibility.attempts' => 2,
            'sso-operations.eligibility.retry_delay_ms' => 0,
            'sso-operations.eligibility.timeout_ms' => 500,
        ]);
        $this->ssoLogPath = sys_get_temp_dir().'/adin-sso-failure-'.bin2hex(random_bytes(6)).'.log';
        config(['logging.channels.sso' => [
            'driver' => 'single',
            'path' => $this->ssoLogPath,
            'level' => 'info',
            'replace_placeholders' => false,
        ]]);
        Log::forgetChannel('sso');
    }

    protected function tearDown(): void
    {
        if (file_exists($this->ssoLogPath)) {
            unlink($this->ssoLogPath);
        }
        parent::tearDown();
    }

    public function test_denial_exchange_failure_and_dependency_outage_emit_correlated_alerted_outcomes(): void
    {
        $correlation = 'syn-corr-failure-0001';
        $this->withHeader('X-Correlation-ID', $correlation);

        $client = $this->createSsoClient(self::CALLBACK);
        $staff = User::factory()->create(['role' => UserRole::REGISTRY, 'is_active' => true]);
        $verifier = bin2hex(random_bytes(32));
        $this->seedFreshAuthentication($staff);
        $this->actingAs($staff, 'web');
        $denialQuery = $this->authorizationQuery(
            $client,
            self::CALLBACK,
            $verifier,
            bin2hex(random_bytes(16)),
            bin2hex(random_bytes(16)),
        );
        $denied = $this->get('/oauth/authorize?'.http_build_query($denialQuery));
        $denied->assertRedirect();
        parse_str((string) parse_url((string) $denied->headers->get('Location'), PHP_URL_QUERY), $callback);
        $this->assertSame('access_denied', $callback['error'] ?? null);

        $denial = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::AuthorizationDenied)
            ->sole();
        $this->assertSame(SsoAuditOutcome::Denied, $denial->outcome);
        $this->assertSame('eligibility_denied', $denial->reason);
        $this->assertSame($correlation, $denial->correlation_id);
        $this->assertSame($staff->getOidcSubject(), $denial->subject);

        $student = $this->createSyntheticStudent();
        $studentVerifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode(
            $client,
            $student['user'],
            self::CALLBACK,
            $studentVerifier,
        );
        Schema::rename('clearance_records', 'clearance_records_unavailable');
        try {
            $unavailable = $this->redeemCode($client, $code, $studentVerifier, self::CALLBACK);
        } finally {
            Schema::rename('clearance_records_unavailable', 'clearance_records');
        }

        $unavailable->assertStatus(503)->assertJsonPath('error', 'temporarily_unavailable');
        $this->assertArrayNotHasKey('access_token', $unavailable->json());
        $this->assertSame(0, DB::table('oauth_access_tokens')->count());

        $dependency = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::DependencyFailure)
            ->sole();
        $this->assertSame(SsoAuditOutcome::Unavailable, $dependency->outcome);
        $this->assertSame('eligibility_source_unavailable', $dependency->reason);
        $this->assertSame($correlation, $dependency->correlation_id);
        $this->assertSame([
            'stage' => 'eligibility',
            'attempts' => 2,
            'retry_delay_ms' => 0,
            'timeout_ms' => 500,
        ], $dependency->metadata);

        $exchange = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::TokenExchangeFailed)
            ->sole();
        $this->assertSame(SsoAuditOutcome::Unavailable, $exchange->outcome);
        $this->assertSame('temporarily_unavailable', $exchange->reason);
        $this->assertSame($correlation, $exchange->correlation_id);
        $this->assertSame((string) $client->getKey(), $exchange->client_id);
        $this->assertSame(['http_status' => 503], $exchange->metadata);

        $rawAudit = SsoAuditEvent::query()->get()->toJson();
        $log = (string) file_get_contents($this->ssoLogPath);
        foreach ([$code, (string) $client->plainSecret, $student['user']->email, $student['user']->name] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $rawAudit);
            $this->assertStringNotContainsString($forbidden, $log);
        }

        $exitCode = Artisan::call('sso:operations:status', ['--json' => true]);
        $snapshot = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(1, $exitCode);
        $this->assertSame('degraded', $snapshot['status']);
        $this->assertContains('eligibility_dependency_failure', $snapshot['alerts']);
        $this->assertSame('sso-log', $snapshot['alert_route']);
        $this->assertSame('E-Portal operations on-call', $snapshot['responsible_responder']);
        $this->assertSame(1, $snapshot['signals']['authorization_denied']);
        $this->assertSame(1, $snapshot['signals']['dependency_failures']);
        $this->assertSame(1, $snapshot['signals']['token_exchange_failed']);
    }

    public function test_eligibility_retry_timeout_budget_stops_before_next_attempt(): void
    {
        config([
            'sso-operations.eligibility.attempts' => 3,
            'sso-operations.eligibility.retry_delay_ms' => 25,
            'sso-operations.eligibility.timeout_ms' => 1,
        ]);
        $student = $this->createSyntheticStudent();
        Schema::rename('clearance_records', 'clearance_records_unavailable');
        try {
            $result = app(StudentEligibilityService::class)->evaluate($student['user']);
        } finally {
            Schema::rename('clearance_records_unavailable', 'clearance_records');
        }

        $this->assertSame(StudentEligibilityStatus::TemporaryUnavailable, $result->status);
        $event = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::DependencyFailure)
            ->sole();
        $this->assertSame([
            'stage' => 'eligibility',
            'attempts' => 1,
            'retry_delay_ms' => 25,
            'timeout_ms' => 1,
        ], $event->metadata);
    }
}
