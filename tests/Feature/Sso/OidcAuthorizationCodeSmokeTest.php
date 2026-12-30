<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Services\TokenVerifier;
use App\Enums\ApplicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class OidcAuthorizationCodeSmokeTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use ObtainsOidcAuthorizationCode;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
    }

    public function test_eligible_student_completes_reference_authorization_code_flow(): void
    {
        $student = $this->createSyntheticStudent([
            'email' => 'synthetic.student@example.test',
        ]);
        $user = $student['user'];
        $redirectUri = 'http://localhost:8000/integrations/oidc/callback';
        $client = $this->createSsoClient($redirectUri);

        $verifier = bin2hex(random_bytes(32));
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));

        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');

        $query = $this->authorizationQuery($client, $redirectUri, $verifier, $state, $nonce);
        $consent = $this->get('/oauth/authorize?'.http_build_query($query));
        $consent->assertOk();
        $consent->assertSee('Synthetic LMS Reference Client');
        $consent->assertSee('OpenID Connect authentication');

        $approval = $this->approveConsent($consent);
        $approval->assertRedirect();
        $location = (string) $approval->headers->get('Location');
        $this->assertStringStartsWith($redirectUri.'?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $callbackQuery);
        $this->assertSame($state, $callbackQuery['state'] ?? null);
        $this->assertNotEmpty($callbackQuery['code'] ?? null);

        $tokenResponse = $this->redeemCode(
            $client,
            (string) $callbackQuery['code'],
            $verifier,
            $redirectUri,
        );

        $tokenResponse->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['access_token', 'id_token', 'expires_in']);
        $this->assertArrayNotHasKey('refresh_token', $tokenResponse->json());

        $this->assertMinimalIdToken(
            (string) $tokenResponse->json('id_token'),
            (string) $client->getKey(),
            $user,
            $nonce,
        );

        $userinfo = $this->withHeader('Authorization', 'Bearer '.$tokenResponse->json('access_token'))
            ->get('/oauth/userinfo');
        $userinfo->assertOk()->assertExactJson(['sub' => $user->getOidcSubject()]);
    }

    public function test_enrolled_provisional_student_also_obtains_intended_recipient_assertion(): void
    {
        $student = $this->createSyntheticStudent(
            applicationAttributes: [
                'status' => ApplicationStatus::ENROLLED,
                'enrolled_at' => now(),
            ],
            studentAttributes: ['academic_status' => 'provisional'],
        );
        $redirectUri = 'http://localhost:8000/integrations/oidc/callback';
        $client = $this->createSsoClient($redirectUri);
        $verifier = bin2hex(random_bytes(32));
        $code = $this->obtainAuthorizationCode($client, $student['user'], $redirectUri, $verifier);

        $tokenResponse = $this->redeemCode($client, $code, $verifier, $redirectUri);

        $tokenResponse->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['access_token', 'id_token', 'expires_in']);
        $this->assertArrayNotHasKey('refresh_token', $tokenResponse->json());
    }

    private function assertMinimalIdToken(string $idToken, string $clientId, User $user, string $nonce): void
    {
        $token = app(TokenVerifier::class)->signedJwt($idToken);
        $this->assertNotNull($token);
        $this->assertSame('RS256', $token->headers()->get('alg'));
        $claims = $token->claims();
        $issuer = rtrim((string) config('oidc-server.issuer'), '/');

        $this->assertSame($issuer, $claims->get('iss'));
        $this->assertSame([$clientId], (array) $claims->get('aud'));
        $this->assertSame($user->getOidcSubject(), $claims->get('sub'));
        $this->assertMatchesRegularExpression('/\Aadin-u-[a-f0-9]{64}\z/', $claims->get('sub'));
        $this->assertNotSame((string) $user->getKey(), $claims->get('sub'));
        $this->assertNotSame($user->email, $claims->get('sub'));
        $this->assertSame($nonce, $claims->get('nonce'));
        $this->assertIsInt($claims->get('auth_time'));
        $this->assertNotNull($claims->get('iat'));
        $this->assertNotNull($claims->get('exp'));

        $claimNames = array_keys($claims->all());
        sort($claimNames);
        $this->assertSame(['aud', 'auth_time', 'exp', 'iat', 'iss', 'nonce', 'sub'], $claimNames);
    }
}
