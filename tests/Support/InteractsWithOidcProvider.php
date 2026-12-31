<?php

namespace Tests\Support;

use Admin9\OidcServer\Contracts\AtomicStateStore;
use Admin9\OidcServer\Services\FreshnessSession;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;

trait InteractsWithOidcProvider
{
    protected InMemoryAtomicStateStore $stateStore;

    protected function configureOidcProviderState(): void
    {
        config(['session.driver' => 'database']);
        $this->stateStore = new InMemoryAtomicStateStore;
        $this->app->instance(AtomicStateStore::class, $this->stateStore);
        $this->configureSyntheticRollout();
    }

    protected function configureSyntheticRollout(): void
    {
        $cohort = $this->syntheticRolloutCohort();
        config([
            'sso-rollout.applications.lms.implemented' => true,
            'sso-rollout.applications.lms.enabled' => true,
            'sso-rollout.applications.lms.client_names' => ['Adin LMS (local)', 'Synthetic LMS Reference Client'],
            'sso-rollout.applications.lms.client_ids' => [],
            'sso-rollout.applications.lms.cohort_ids' => [$cohort->id],
            'sso-rollout.applications.lms.entry_url' => 'http://localhost:8000/',
            'sso-rollout.applications.elibrary.implemented' => true,
            'sso-rollout.applications.elibrary.enabled' => true,
            'sso-rollout.applications.elibrary.client_names' => [
                'Synthetic Library Reference Client',
                'Synthetic Negative Library Reference Client',
            ],
            'sso-rollout.applications.elibrary.client_ids' => [],
            'sso-rollout.applications.elibrary.cohort_ids' => [$cohort->id],
            'sso-rollout.applications.elibrary.entry_url' => 'https://library.example.test/',
        ]);
    }

    protected function createSsoClient(
        string $redirectUri = 'http://localhost:8000/integrations/oidc/callback',
        string $name = 'Synthetic LMS Reference Client',
    ): Client {
        $client = app(ClientRepository::class)
            ->createAuthorizationCodeGrantClient($name, [$redirectUri], true);
        $this->assertNotNull($client->plainSecret);

        return $client;
    }

    protected function seedFreshAuthentication(User $user): void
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

    protected function pkceChallenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    /**
     * @return array<string, string>
     */
    protected function authorizationQuery(
        Client $client,
        string $redirectUri,
        string $verifier,
        string $state,
        string $nonce,
        string $scope = 'openid',
    ): array {
        return [
            'response_type' => 'code',
            'client_id' => (string) $client->getKey(),
            'redirect_uri' => $redirectUri,
            'scope' => $scope,
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $this->pkceChallenge($verifier),
            'code_challenge_method' => 'S256',
        ];
    }

    protected function approveConsent(TestResponse $consent): TestResponse
    {
        $transaction = $this->hiddenInput($consent, 'transaction');
        $authToken = $this->hiddenInput($consent, 'auth_token');
        $this->persistSessionCookie($consent);

        return $this->post('/oauth/authorize', [
            'transaction' => $transaction,
            'auth_token' => $authToken,
        ]);
    }

    protected function redeemCode(
        Client $client,
        string $code,
        string $verifier,
        string $redirectUri,
    ): TestResponse {
        return $this->post('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $client->getKey(),
            'client_secret' => $client->plainSecret,
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $verifier,
        ], ['Accept' => 'application/json']);
    }

    protected function persistSessionCookie(TestResponse $response): void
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

    protected function hiddenInput(TestResponse $response, string $name): string
    {
        $pattern = '/name="'.preg_quote($name, '/').'" value="([^"]+)"/';
        $this->assertSame(1, preg_match($pattern, (string) $response->getContent(), $matches));

        return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
    }
}
