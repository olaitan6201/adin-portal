<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Events\OidcLogoutInitiated;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\Sso\StudentSessionLifecycle;
use App\Services\Sso\StudentSessionRevocationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class ProviderLifecycleReferenceTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use ObtainsOidcAuthorizationCode;
    use RefreshDatabase;

    private const CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    private const PROBE = '/_lifecycle/probe';

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
        Route::middleware(['web', 'auth'])->get(self::PROBE, fn () => response('active'));
        Route::middleware('web')->get('/_lifecycle/login/{user}', function (User $user) {
            Auth::login($user);

            return response('logged');
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_portal_student_login_records_lifecycle_metadata_and_enforces_idle_and_absolute_limits(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));
        $student = $this->createSyntheticStudent();
        $user = $student['user'];

        $this->actingAs($user, 'web');
        $this->withSession($this->lifecycleSession(
            authenticatedAt: now()->timestamp - 60,
            lastActivityAt: now()->timestamp - 29 * 60,
        ));
        $this->get(self::PROBE)->assertOk()->assertSee('active');
        $this->assertSame(now()->timestamp, session(StudentSessionLifecycle::LAST_ACTIVITY_AT_KEY));

        $idle = $this->createSyntheticStudent()['user'];
        $this->actingAs($idle, 'web');
        $this->withSession($this->lifecycleSession(
            authenticatedAt: now()->timestamp - 40 * 60,
            lastActivityAt: now()->timestamp - 31 * 60,
        ));
        $this->get(self::PROBE)->assertRedirect(route('login'));
        $this->assertGuest('web');

        $absolute = $this->createSyntheticStudent()['user'];
        $this->actingAs($absolute, 'web');
        $this->withSession($this->lifecycleSession(
            authenticatedAt: now()->timestamp - 481 * 60,
            lastActivityAt: now()->timestamp - 60,
        ));
        $this->get(self::PROBE)->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_login_event_populates_lifecycle_metadata_for_students_only(): void
    {
        $student = $this->createSyntheticStudent()['user'];
        $this->get('/_lifecycle/login/'.$student->id)->assertOk();
        $this->assertIsInt(session(StudentSessionLifecycle::AUTHENTICATED_AT_KEY));
        $this->assertIsInt(session(StudentSessionLifecycle::LAST_ACTIVITY_AT_KEY));

        $staff = User::factory()->create(['role' => UserRole::REGISTRY, 'is_active' => true]);
        Auth::logout();
        $this->flushSession();
        $this->get('/_lifecycle/login/'.$staff->id)->assertOk();
        $this->assertFalse(session()->has(StudentSessionLifecycle::AUTHENTICATED_AT_KEY));
        $this->assertFalse(session()->has(StudentSessionLifecycle::LAST_ACTIVITY_AT_KEY));
    }

    public function test_central_authentication_age_forces_fresh_student_authentication_before_code_issuance(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $this->seedFreshAuthentication($student['user']);
        $this->actingAs($student['user'], 'web');

        Carbon::setTestNow(now()->addMinutes(16));
        $query = $this->authorizationQuery(
            $client,
            self::CALLBACK,
            $verifier,
            bin2hex(random_bytes(16)),
            bin2hex(random_bytes(16)),
        );

        $response = $this->get('/oauth/authorize?'.http_build_query($query));

        $response->assertRedirect(route('login'));
        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
    }

    public function test_revocation_ends_portal_session_and_denies_existing_tokens_codes_and_pending_attempts(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));
        $student = $this->createSyntheticStudent();
        $user = $student['user'];
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $token = $this->obtainTokenResponse($client, $user, $verifier);
        $token->assertOk();
        $accessToken = (string) $token->json('access_token');
        $code = $this->obtainAuthorizationCode($client, $user, self::CALLBACK, $verifier);

        $this->actingAs($user, 'web');
        $this->withSession($this->lifecycleSession(now()->timestamp - 60, now()->timestamp - 60));
        app(StudentSessionRevocationService::class)->revoke($user);

        $this->get(self::PROBE)->assertRedirect(route('login'));
        $this->assertGuest('web');

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->get('/oauth/userinfo')
            ->assertStatus(403)
            ->assertJsonPath('error', 'access_denied');

        $redeem = $this->redeemCode($client, $code, $verifier, self::CALLBACK);
        $redeem->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        $this->assertArrayNotHasKey('access_token', $redeem->json());

        Carbon::setTestNow(now()->addSeconds(2));
        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $freshCode = $this->obtainAuthorizationCode($client, $user, self::CALLBACK, $verifier);
        $freshToken = $this->redeemCode($client, $freshCode, $verifier, self::CALLBACK);
        $freshToken->assertOk();
        $this->assertArrayHasKey('access_token', $freshToken->json());
    }

    public function test_revoked_pending_attempt_cannot_be_revived_after_fresh_login(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));
        $student = $this->createSyntheticStudent();
        $user = $student['user'];
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $consent = $this->beginConsent($client, $user, $verifier);
        $transaction = $this->hiddenInput($consent, 'transaction');
        $authToken = $this->hiddenInput($consent, 'auth_token');
        $cookie = $this->sessionCookieValue($consent);

        app(StudentSessionRevocationService::class)->revoke($user);
        $this->post('/oauth/authorize', [
            'transaction' => $transaction,
            'auth_token' => $authToken,
        ])->assertRedirect(route('login'));
        $this->assertSame(0, DB::table('oauth_auth_codes')->count());

        Carbon::setTestNow(now()->addSeconds(2));
        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $this->withUnencryptedCookie((string) config('session.cookie'), $cookie)
            ->post('/oauth/authorize', [
                'transaction' => $transaction,
                'auth_token' => $authToken,
            ])->assertStatus(400);
        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
    }

    public function test_eligibility_suspension_denies_pending_attempt_and_portal_session_until_reinstatement(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));
        $student = $this->createSyntheticStudent();
        $user = $student['user'];
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $consent = $this->beginConsent($client, $user, $verifier);
        $transaction = $this->hiddenInput($consent, 'transaction');
        $authToken = $this->hiddenInput($consent, 'auth_token');

        DB::table('users')->where('id', $user->id)->update(['is_active' => false]);
        $approval = $this->post('/oauth/authorize', [
            'transaction' => $transaction,
            'auth_token' => $authToken,
        ]);
        $approval->assertRedirect();
        $location = (string) $approval->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $callback);
        $this->assertSame('access_denied', $callback['error'] ?? null);
        $this->assertArrayNotHasKey('code', $callback);

        $this->actingAs($user, 'web');
        $this->withSession($this->lifecycleSession(now()->timestamp - 60, now()->timestamp - 60));
        $this->get(self::PROBE)->assertRedirect(route('login'));
        $this->assertGuest('web');

        DB::table('users')->where('id', $user->id)->update(['is_active' => true]);
        $this->withUnencryptedCookie((string) config('session.cookie'), $this->sessionCookieValue($consent))
            ->post('/oauth/authorize', [
                'transaction' => $transaction,
                'auth_token' => $authToken,
            ])->assertStatus(400);
        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
        $this->unencryptedCookies = [];
        $this->defaultCookies = [];

        Carbon::setTestNow(now()->addSeconds(2));
        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $freshCode = $this->obtainAuthorizationCode($client, $user, self::CALLBACK, $verifier);
        $this->redeemCode($client, $freshCode, $verifier, self::CALLBACK)->assertOk();
    }

    public function test_logout_invalidates_pending_attempt_but_is_current_browser_only(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));
        $student = $this->createSyntheticStudent();
        $user = $student['user'];
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $consent = $this->beginConsent($client, $user, $verifier);
        $transaction = $this->hiddenInput($consent, 'transaction');
        $authToken = $this->hiddenInput($consent, 'auth_token');
        $oldCookie = $this->sessionCookieValue($consent);
        Event::fake([OidcLogoutInitiated::class]);

        $logout = $this->get('/oauth/logout?'.http_build_query(['client_id' => (string) $client->getKey()]));
        $logout->assertOk();
        $challenge = $this->hiddenInput($logout, 'confirmation');
        $this->persistSessionCookie($logout);
        $this->post('/oauth/logout/confirm', ['confirmation' => $challenge])
            ->assertRedirect('/');
        $this->assertGuest('web');
        $this->assertNull(DB::table('users')->where('id', $user->id)->value('sso_sessions_revoked_at'));
        Event::assertDispatched(OidcLogoutInitiated::class, function (OidcLogoutInitiated $event) use ($user, $client): bool {
            return (string) $event->userId === (string) $user->id
                && (string) $event->clientId === (string) $client->getKey();
        });

        $this->withUnencryptedCookie((string) config('session.cookie'), $oldCookie)
            ->post('/oauth/authorize', [
                'transaction' => $transaction,
                'auth_token' => $authToken,
            ])->assertStatus(400);
        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
    }

    public function test_valid_id_token_hint_ends_student_session_with_subject_and_client_correlation(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));
        $student = $this->createSyntheticStudent();
        $user = $student['user'];
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $token = $this->obtainTokenResponse($client, $user, $verifier);
        $token->assertOk();
        Event::fake([OidcLogoutInitiated::class]);

        $this->get('/oauth/logout?'.http_build_query([
            'id_token_hint' => (string) $token->json('id_token'),
            'client_id' => (string) $client->getKey(),
        ]))->assertRedirect('/');

        $this->assertGuest('web');
        Event::assertDispatched(OidcLogoutInitiated::class, function (OidcLogoutInitiated $event) use ($user, $client): bool {
            return (string) $event->userId === (string) $user->id
                && (string) $event->clientId === (string) $client->getKey();
        });
    }

    public function test_staff_session_is_not_affected_by_student_lifecycle_or_revocation(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));
        $staff = User::factory()->create(['role' => UserRole::REGISTRY, 'is_active' => true]);
        DB::table('users')->where('id', $staff->id)->update(['sso_sessions_revoked_at' => now()]);
        $this->actingAs($staff, 'web');
        $this->withSession($this->lifecycleSession(
            authenticatedAt: now()->timestamp - 10 * 60 * 60,
            lastActivityAt: now()->timestamp - 10 * 60 * 60,
        ));

        $this->get(self::PROBE)->assertOk()->assertSee('active');
        $this->assertAuthenticatedAs($staff, 'web');
    }

    private function lifecycleSession(int $authenticatedAt, int $lastActivityAt): array
    {
        return [
            StudentSessionLifecycle::AUTHENTICATED_AT_KEY => $authenticatedAt,
            StudentSessionLifecycle::LAST_ACTIVITY_AT_KEY => $lastActivityAt,
        ];
    }

    private function beginConsent($client, User $user, string $verifier): TestResponse
    {
        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $query = $this->authorizationQuery(
            $client,
            self::CALLBACK,
            $verifier,
            bin2hex(random_bytes(16)),
            bin2hex(random_bytes(16)),
        );
        $consent = $this->get('/oauth/authorize?'.http_build_query($query));
        $consent->assertOk();

        return $consent;
    }

    private function obtainTokenResponse($client, User $user, string $verifier): TestResponse
    {
        $code = $this->obtainAuthorizationCode($client, $user, self::CALLBACK, $verifier);

        return $this->redeemCode($client, $code, $verifier, self::CALLBACK);
    }

    private function sessionCookieValue(TestResponse $response): string
    {
        $name = (string) config('session.cookie');
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === $name) {
                return (string) $cookie->getValue();
            }
        }
        $this->fail('Expected session cookie was not set.');
    }
}
