<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Models\OidcClient;
use App\Services\Sso\ClientRegistrar;
use App\Services\Sso\ClientRegistrationPolicy;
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

        $this->assertInvalid(fn () => $policy->definition('elibrary'));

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
            ['name' => null],
            ['redirect_uris' => [null]],
        ];

        foreach ($invalidDefinitions as $overrides) {
            config(['sso-clients.lms' => $this->clientDefinition($overrides)]);
            $this->assertInvalid(fn () => $policy->definition('lms'));
        }
    }

    public function test_registration_requires_https_outside_local_and_testing(): void
    {
        $this->app['env'] = 'fixture';
        $registrar = app(ClientRegistrar::class);
        $this->assertInvalid(fn () => $registrar->provision('lms'));
        $this->assertSame(0, OidcClient::query()->count());

        $callback = 'https://lms.example.test/callback';
        config(['sso-clients.lms.redirect_uris' => [$callback]]);
        $registration = $registrar->provision('lms');
        $this->assertSame([$callback], $registration->client->redirect_uris);
    }

    public function test_registration_uses_the_configured_name_and_exact_callback(): void
    {
        config([
            'sso-clients.lms.name' => 'Test campus',
            'sso-clients.lms.redirect_uris' => ['http://localhost:8100/callback'],
        ]);

        $client = app(ClientRegistrar::class)->provision('lms')->client;
        $this->assertSame('Test campus', $client->name);
        $this->assertSame(['http://localhost:8100/callback'], $client->redirect_uris);
    }

    public function test_unconfigured_library_cannot_be_registered(): void
    {
        $encodedConfig = json_encode(config('sso-clients'), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('PRIVATE KEY', $encodedConfig);
        $this->assertStringNotContainsString('CLIENT_SECRET=', $encodedConfig);
        $this->assertNull(config('passport.private_key'));
        $this->assertNull(config('passport.public_key'));

        $path = sys_get_temp_dir().'/adin-sso-elibrary-'.bin2hex(random_bytes(6));
        try {
            $exitCode = Artisan::call('sso:client:register', [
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
        config(['sso-clients.elibrary' => $this->clientDefinition([
            'name' => 'Isolated E-Library Policy Fixture',
            'redirect_uris' => ['https://library.example.test/integrations/oidc/callback'],
        ])]);

        $registrar = app(ClientRegistrar::class);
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

        config(['sso-clients.elibrary' => $this->clientDefinition([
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
