<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Models\OidcClient;
use App\Services\Sso\ClientRegistrationPolicy;
use App\Services\Sso\LocalClientRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class ClientRegistrationPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    public function test_policy_rejects_inexact_unsafe_and_non_auth_code_registrations(): void
    {
        $policy = app(ClientRegistrationPolicy::class);

        $this->assertInvalid(fn () => $policy->definition('lms', 'production'));
        $this->assertInvalid(fn () => $policy->definition('elibrary', 'local'));

        $invalidDefinitions = [
            ['redirect_uris' => ['http://localhost:8000/*']],
            ['redirect_uris' => ['http://localhost:8000']],
            ['redirect_uris' => ['http://lms.example.test/integrations/oidc/callback']],
            ['redirect_uris' => ['http://localhost:8000/integrations/oidc/callback#fragment']],
            ['redirect_uris' => ['https://user:pass@lms.example.test/integrations/oidc/callback']],
            ['grant_types' => ['authorization_code', 'refresh_token']],
            ['scopes' => ['openid', 'profile']],
            ['confidential' => false],
            ['enabled' => false],
            ['template_only' => true],
        ];

        foreach ($invalidDefinitions as $overrides) {
            config(['sso-clients.local.lms' => $this->clientDefinition($overrides)]);
            $this->assertInvalid(fn () => $policy->definition('lms', 'local'));
        }
    }

    public function test_planned_elibrary_and_production_templates_remain_unregistered_references(): void
    {
        $this->assertFalse((bool) config('sso-clients.production_templates.active'));
        $this->assertStringContainsString('M-05', (string) config('sso-clients.production_templates.gated_by'));

        $lmsTemplate = config('sso-clients.production_templates.clients.lms');
        $this->assertIsArray($lmsTemplate);
        $this->assertSame('https://eportal.adin-ou.edu.ng', $lmsTemplate['issuer']);
        $this->assertNull($lmsTemplate['client_id']);
        $this->assertSame(['https://lms.adin-ou.edu.ng/integrations/oidc/callback'], $lmsTemplate['redirect_uris']);
        $this->assertSame([], $lmsTemplate['post_logout_redirect_uris']);

        $libraryTemplate = config('sso-clients.production_templates.clients.elibrary');
        $this->assertIsArray($libraryTemplate);
        $this->assertSame('https://eportal.adin-ou.edu.ng', $libraryTemplate['issuer']);
        $this->assertNull($libraryTemplate['client_id']);
        $this->assertSame([], $libraryTemplate['redirect_uris']);
        $this->assertSame([], $libraryTemplate['post_logout_redirect_uris']);

        $encodedConfig = json_encode(config('sso-clients'), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('PRIVATE KEY', $encodedConfig);
        $this->assertStringNotContainsString('CLIENT_SECRET=', $encodedConfig);
        $this->assertNull(config('passport.private_key'));
        $this->assertNull(config('passport.public_key'));

        $path = sys_get_temp_dir().'/adin-sso-elibrary-'.bin2hex(random_bytes(6));
        try {
            $exitCode = Artisan::call('sso:client:local', [
                'key' => 'elibrary',
                '--credential-file' => $path,
            ]);
            $this->assertNotSame(0, $exitCode);
            $this->assertSame(0, OidcClient::query()->count());
            $this->assertFileDoesNotExist($path);
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }

    public function test_two_clients_keep_distinct_identities_secrets_and_redirects(): void
    {
        config(['sso-clients.local.elibrary' => $this->clientDefinition([
            'name' => 'Isolated E-Library Policy Fixture',
            'redirect_uris' => ['https://library.example.test/integrations/oidc/callback'],
        ])]);

        $registrar = app(LocalClientRegistrar::class);
        $lms = $registrar->provision('lms');
        $library = $registrar->provision('elibrary');

        $this->assertNotSame((string) $lms->client->getKey(), (string) $library->client->getKey());
        $this->assertNotSame($lms->plainSecret, $library->plainSecret);
        $this->assertNotSame((string) $lms->client->secret, (string) $library->client->secret);
        $this->assertTrue(Hash::check((string) $lms->plainSecret, (string) $lms->client->secret));
        $this->assertTrue(Hash::check((string) $library->plainSecret, (string) $library->client->secret));
        $this->assertFalse(Hash::check((string) $lms->plainSecret, (string) $library->client->secret));
        $this->assertFalse(Hash::check((string) $library->plainSecret, (string) $lms->client->secret));
        $this->assertSame([self::CALLBACK], $lms->client->redirect_uris);
        $this->assertSame(['https://library.example.test/integrations/oidc/callback'], $library->client->redirect_uris);
        $this->assertSame(2, OidcClient::query()->count());

        config(['sso-clients.local.elibrary' => $this->clientDefinition([
            'name' => 'Isolated E-Library Policy Fixture',
            'redirect_uris' => [self::CALLBACK],
        ])]);
        $this->assertInvalid(fn () => $registrar->provision('lms'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function clientDefinition(array $overrides = []): array
    {
        return array_merge([
            'enabled' => true,
            'template_only' => false,
            'name' => 'Synthetic OIDC Client',
            'confidential' => true,
            'redirect_uris' => [self::CALLBACK],
            'post_logout_redirect_uris' => [],
            'grant_types' => ['authorization_code'],
            'scopes' => ['openid'],
        ], $overrides);
    }

    private function assertInvalid(callable $callback): void
    {
        try {
            $callback();
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Expected the client registration policy to reject this configuration.');
    }
}
