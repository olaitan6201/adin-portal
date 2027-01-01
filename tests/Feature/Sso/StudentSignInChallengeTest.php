<?php

namespace Tests\Feature\Sso;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Client;
use Livewire\Drawer\Utils;
use Livewire\Livewire;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\TestCase;

class StudentSignInChallengeTest extends TestCase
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

    public function test_student_sign_in_resumes_the_original_request_and_requires_consent_before_exchange(): void
    {
        $student = $this->createSyntheticStudent()['user'];
        $client = $this->createSsoClient(self::CALLBACK);
        $verifier = bin2hex(random_bytes(32));
        $state = bin2hex(random_bytes(16));

        $resume = $this->signInDuringAuthorization($student, $client, $verifier, $state);
        $this->assertStringStartsWith(route('oidc.authorizations.continue').'?', $resume);
        $consent = $this->get($resume)->assertOk();
        $this->assertDatabaseCount('oauth_auth_codes', 0);

        $approval = $this->approveConsent($consent)->assertRedirect();
        $location = $approval->headers->get('Location');
        $this->assertStringStartsWith(self::CALLBACK.'?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $callback);
        $this->assertSame($state, $callback['state']);
        $this->redeemCode($client, $callback['code'], $verifier, self::CALLBACK)
            ->assertOk()->assertJsonStructure(['access_token', 'id_token']);
    }

    public function test_applicant_sign_in_cancels_the_student_challenge_without_issuing_a_code(): void
    {
        $applicant = User::factory()->create(['role' => UserRole::APPLICANT]);
        $client = $this->createSsoClient(self::CALLBACK);
        $state = bin2hex(random_bytes(16));

        $location = $this->signInDuringAuthorization($applicant, $client, bin2hex(random_bytes(32)), $state);

        $this->assertStringStartsWith(self::CALLBACK.'?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $callback);
        $this->assertSame($state, $callback['state']);
        $this->assertSame('access_denied', $callback['error']);
        $this->assertArrayNotHasKey('code', $callback);
        $this->assertDatabaseCount('oauth_auth_codes', 0);
    }

    private function signInDuringAuthorization(User $user, Client $client, string $verifier, string $state): string
    {
        $query = $this->authorizationQuery($client, self::CALLBACK, $verifier, $state, bin2hex(random_bytes(16)));
        $challenge = $this->get('/oauth/authorize?'.http_build_query($query))->assertRedirectToRoute('login');
        $this->persistSessionCookie($challenge);
        $form = $this->get(route('login'))->assertOk();
        $this->persistSessionCookie($form);

        // Use the update endpoint so session middleware carries the challenge through login and session rotation.
        $snapshot = Utils::extractAttributeDataFromHtml($form->getContent(), 'wire:snapshot');
        $login = $this->withCredentials()->postJson(Livewire::getUpdateUri(), [
            'components' => [[
                'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
                'updates' => ['identifier' => $user->email, 'password' => 'password'],
                'calls' => [['method' => 'login', 'params' => [], 'path' => '']],
            ]],
        ], ['X-Livewire' => 'true']);
        $login->assertOk()->assertJsonStructure(['components' => [['effects' => ['redirect']]]]);
        $this->persistSessionCookie($login);
        $this->app['auth']->forgetGuards();

        return $login->json('components.0.effects.redirect');
    }
}
