<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Contracts\OidcUserInterface;
use Admin9\OidcServer\Services\PassportKeys;
use App\Models\User;
use Laravel\Passport\Passport;
use Tests\TestCase;

class OidcProviderMetadataTest extends TestCase
{
    public function test_discovery_document_matches_configured_issuer_and_capabilities(): void
    {
        $issuer = rtrim((string) config('oidc-server.issuer'), '/');

        $response = $this->getJson('/.well-known/openid-configuration');

        $response->assertOk()
            ->assertJsonPath('issuer', $issuer)
            ->assertJsonPath('authorization_endpoint', $issuer.'/oauth/authorize')
            ->assertJsonPath('token_endpoint', $issuer.'/oauth/token')
            ->assertJsonPath('userinfo_endpoint', $issuer.'/oauth/userinfo')
            ->assertJsonPath('jwks_uri', $issuer.'/.well-known/jwks.json')
            ->assertJsonPath('end_session_endpoint', $issuer.'/oauth/logout')
            ->assertJsonPath('introspection_endpoint', $issuer.'/oauth/introspect')
            ->assertJsonPath('revocation_endpoint', $issuer.'/oauth/revoke')
            ->assertJsonPath('response_types_supported', ['code'])
            ->assertJsonPath('scopes_supported', ['openid'])
            ->assertJsonPath('subject_types_supported', ['public'])
            ->assertJsonPath('id_token_signing_alg_values_supported', ['RS256'])
            ->assertJsonPath('code_challenge_methods_supported', ['S256'])
            ->assertJsonPath('token_endpoint_auth_methods_supported', ['client_secret_basic', 'client_secret_post'])
            ->assertJsonPath('grant_types_supported', ['authorization_code', 'refresh_token', 'client_credentials']);

        $claims = $response->json('claims_supported');
        $this->assertContains('sub', $claims);
        $this->assertContains('auth_time', $claims);
        $this->assertNotContains('email', $claims);
        $this->assertNotContains('name', $claims);
    }

    public function test_jwks_exposes_the_provider_signing_public_key(): void
    {
        $response = $this->getJson('/.well-known/jwks.json');

        $response->assertOk()
            ->assertJsonCount(1, 'keys')
            ->assertJsonPath('keys.0.kty', 'RSA')
            ->assertJsonPath('keys.0.alg', 'RS256')
            ->assertJsonPath('keys.0.use', 'sig');

        $jwk = $response->json('keys.0');
        $publicKey = app(PassportKeys::class)->key('public')->contents();
        $details = openssl_pkey_get_details(openssl_pkey_get_public($publicKey));

        $this->assertSame($this->base64Url($details['rsa']['n']), $jwk['n']);
        $this->assertSame($this->base64Url($details['rsa']['e']), $jwk['e']);
        $this->assertSame(substr(hash('sha256', $publicKey), 0, 16), $jwk['kid']);
    }

    public function test_provider_configuration_uses_isolated_issuer_and_authoritative_user_model(): void
    {
        $this->assertSame(rtrim((string) config('app.url'), '/'), rtrim((string) config('oidc-server.issuer'), '/'));
        $this->assertSame(User::class, config('oidc-server.user_model'));
        $this->assertSame('web', config('passport.guard'));
        $this->assertSame('passport', config('auth.guards.api.driver'));
        $this->assertSame('users', config('auth.guards.api.provider'));
        $this->assertSame(['openid'], config('oidc-server.default_scopes'));
        $this->assertArrayHasKey('openid', config('oidc-server.scopes'));
        $this->assertSame(User::class, config('auth.providers.users.model'));
        $this->assertTrue(is_subclass_of(User::class, OidcUserInterface::class));
    }

    public function test_local_signing_private_key_stays_in_provider_storage_with_restricted_permissions(): void
    {
        $privateKeyPath = Passport::keyPath('oauth-private.key');
        $publicKeyPath = Passport::keyPath('oauth-public.key');

        $this->assertStringStartsWith(storage_path(), $privateKeyPath);
        $this->assertFileExists($privateKeyPath);
        $this->assertFileExists($publicKeyPath);
        $this->assertSame(0600, fileperms($privateKeyPath) & 0777);
        $this->assertTrue(empty(config('passport.private_key')));
        $this->assertTrue(empty(config('passport.public_key')));
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
