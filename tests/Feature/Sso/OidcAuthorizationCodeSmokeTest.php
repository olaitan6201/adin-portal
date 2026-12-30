<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Contracts\AtomicStateStore;
use Admin9\OidcServer\Services\FreshnessSession;
use Admin9\OidcServer\Services\TokenVerifier;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\ClientRepository;
use Tests\Support\InMemoryAtomicStateStore;
use Tests\TestCase;

class OidcAuthorizationCodeSmokeTest extends TestCase
{
    use RefreshDatabase;

    private InMemoryAtomicStateStore $stateStore;

    protected function setUp(): void
    {
        parent::setUp();
        config(['session.driver' => 'database']);
        $this->stateStore = new InMemoryAtomicStateStore;
        $this->app->instance(AtomicStateStore::class, $this->stateStore);
    }

    public function test_authenticated_portal_user_completes_reference_authorization_code_flow(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::STUDENT,
            'is_active' => true,
            'email' => 'synthetic.student@example.test',
        ]);
        $redirectUri = 'http://localhost:8000/integrations/oidc/callback';
        $client = app(ClientRepository::class)
            ->createAuthorizationCodeGrantClient('Synthetic LMS Reference Client', [$redirectUri], true);
        $this->assertNotNull($client->plainSecret);

        $verifier = bin2hex(random_bytes(32));
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));

        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');

        $authorizeUrl = '/oauth/authorize?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $client->getKey(),
            'redirect_uri' => $redirectUri,
            'scope' => 'openid',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);

        $consent = $this->get($authorizeUrl);
        $consent->assertOk();
        $consent->assertSee('Synthetic LMS Reference Client');
        $consent->assertSee('OpenID Connect authentication');

        $transaction = $this->hiddenInput($consent, 'transaction');
        $authToken = $this->hiddenInput($consent, 'auth_token');
        $this->persistSessionCookie($consent);

        $approval = $this->post('/oauth/authorize', [
            'transaction' => $transaction,
            'auth_token' => $authToken,
        ]);
        $approval->assertRedirect();
        $location = (string) $approval->headers->get('Location');
        $this->assertStringStartsWith($redirectUri.'?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $callbackQuery);
        $this->assertSame($state, $callbackQuery['state'] ?? null);
        $this->assertNotEmpty($callbackQuery['code'] ?? null);

        $tokenResponse = $this->post('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $client->getKey(),
            'client_secret' => $client->plainSecret,
            'code' => $callbackQuery['code'],
            'redirect_uri' => $redirectUri,
            'code_verifier' => $verifier,
        ], ['Accept' => 'application/json']);

        $tokenResponse->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['access_token', 'id_token', 'expires_in']);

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

    private function seedFreshAuthentication(User $user): void
    {
        $state = [
            'schema' => 1,
            'binding' => bin2hex(random_bytes(32)),
            'revision' => bin2hex(random_bytes(32)),
            'authentications' => [
                'web' => [
                    'guard' => 'web',
                    'model' => User::class,
                    'user_id' => (string) $user->getKey(),
                    'auth_time' => now()->timestamp,
                    'generation' => bin2hex(random_bytes(32)),
                ],
            ],
            'transactions' => [],
        ];
        $this->assertTrue($this->stateStore->create('session:'.$state['binding'], $state['revision'], 600));
        $this->withSession([FreshnessSession::KEY => $state]);
    }

    private function persistSessionCookie(TestResponse $response): void
    {
        $name = (string) config('session.cookie');
        $cookie = null;
        foreach ($response->headers->getCookies() as $candidate) {
            if ($candidate->getName() === $name) {
                $cookie = $candidate;
                break;
            }
        }
        $this->assertNotNull($cookie, 'Expected session cookie was not set.');
        $this->withUnencryptedCookie($name, (string) $cookie->getValue());
    }

    private function hiddenInput(TestResponse $response, string $name): string
    {
        $pattern = '/name="'.preg_quote($name, '/').'" value="([^"]+)"/';
        $this->assertSame(1, preg_match($pattern, (string) $response->getContent(), $matches));

        return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
    }

    private function assertMinimalIdToken(string $idToken, string $clientId, User $user, string $nonce): void
    {
        $token = app(TokenVerifier::class)->signedJwt($idToken);
        $this->assertNotNull($token);
        $claims = $token->claims();
        $issuer = rtrim((string) config('oidc-server.issuer'), '/');

        $this->assertSame($issuer, $claims->get('iss'));
        $this->assertContains($clientId, (array) $claims->get('aud'));
        $this->assertSame($user->getOidcSubject(), $claims->get('sub'));
        $this->assertSame($nonce, $claims->get('nonce'));
        $this->assertIsInt($claims->get('auth_time'));
        $this->assertNotNull($claims->get('exp'));
        $this->assertFalse($claims->has('email'));
        $this->assertFalse($claims->has('name'));
        $this->assertFalse($claims->has('phone'));
    }
}
