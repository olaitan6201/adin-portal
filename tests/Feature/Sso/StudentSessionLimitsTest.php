<?php

namespace Tests\Feature\Sso;

use App\Services\Sso\StudentSessionLifecycle;
use App\Services\Sso\StudentSessionPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;

class StudentSessionLimitsTest extends PortalTestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;

    private const CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    public static function expiredSessions(): array
    {
        return [
            'idle for 30 minutes' => [1800, 1800],
            'active for eight hours' => [28800, 1],
        ];
    }

    #[DataProvider('expiredSessions')]
    public function test_larger_settings_cannot_extend_a_student_session(int $age, int $idle): void
    {
        $this->freezeSecond();
        $this->configureOidcProviderState();
        config([
            'sso-lifecycle.student_session.idle_minutes' => 60,
            'sso-lifecycle.student_session.absolute_minutes' => 600,
        ]);
        $this->actingAs($this->createSyntheticStudent()['user'], 'web')->withSession([
            StudentSessionLifecycle::AUTHENTICATED_AT_KEY => now()->timestamp - $age,
            StudentSessionLifecycle::LAST_ACTIVITY_AT_KEY => now()->timestamp - $idle,
        ]);

        $this->get(route('student.dashboard'))->assertRedirectToRoute('login');
        $this->assertGuest('web');
    }

    public function test_shorter_settings_and_client_freshness_requests_still_apply(): void
    {
        config([
            'sso-lifecycle.student_session.idle_minutes' => 10,
            'sso-lifecycle.student_session.absolute_minutes' => 60,
            'sso-lifecycle.authentication.max_age_minutes' => 5,
        ]);
        $policy = app(StudentSessionPolicy::class);

        $this->assertSame(600, $policy->idleSeconds());
        $this->assertSame(3600, $policy->absoluteSeconds());
        $this->assertSame(300, $policy->effectiveMaxAge(900));
        $this->assertSame(60, $policy->effectiveMaxAge(60));
        $this->assertSame(0, $policy->effectiveMaxAge(0));
    }

    public function test_authentication_that_expires_between_consent_and_redemption_cannot_issue_tokens(): void
    {
        $this->freezeSecond();
        $this->configureOidcProviderState();
        config(['sso-lifecycle.authentication.max_age_minutes' => 60]);
        $user = $this->createSyntheticStudent()['user'];
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $state = bin2hex(random_bytes(16));
        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $this->travel(900)->seconds();
        $query = $this->authorizationQuery($client, self::CALLBACK, $verifier, $state, bin2hex(random_bytes(16)));
        $consent = $this->get('/oauth/authorize?'.http_build_query($query))->assertOk();
        $approval = $this->approveConsent($consent)->assertRedirect();
        parse_str(parse_url($approval->headers->get('Location'), PHP_URL_QUERY), $callback);
        $this->assertSame($state, $callback['state']);
        $this->assertNotEmpty($callback['code']);

        $this->travel(1)->second();
        $this->redeemCode($client, $callback['code'], $verifier, self::CALLBACK)
            ->assertBadRequest()->assertJsonPath('error', 'invalid_grant');
        $this->assertDatabaseCount('oauth_access_tokens', 0);
    }
}
