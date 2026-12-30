<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Models\OidcClient;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;

class LocalClientRegistrar
{
    public function __construct(private ClientRegistrationPolicy $policy) {}

    public function provision(string $key, bool $rotateSecret = false): LocalClientRegistration
    {
        $definition = $this->policy->definition($key);
        $this->assertIndependentRedirects($key, $definition);

        $modelClass = (string) config('oidc-server.client_model', OidcClient::class);
        $client = $modelClass::query()->where('name', $definition['name'])->first();

        if (! $client instanceof Client) {
            $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
                $definition['name'],
                $definition['redirect_uris'],
                true,
            );
            $client->forceFill(['grant_types' => ['authorization_code']])->save();
            $plainSecret = $client->plainSecret;
            $client->refresh();

            return new LocalClientRegistration($client, true, $plainSecret);
        }

        $client->forceFill([
            'redirect_uris' => $definition['redirect_uris'],
            'grant_types' => ['authorization_code'],
            'revoked' => false,
        ]);

        if ($client->isDirty()) {
            $client->save();
        }

        $plainSecret = null;
        if ($rotateSecret) {
            $client->forceFill(['secret' => Str::random(64)]);
            $plainSecret = $client->plainSecret;
            $client->save();
            $client->refresh();
        }

        return new LocalClientRegistration($client, false, $plainSecret);
    }

    /**
     * @param  array{redirect_uris: list<string>}  $definition
     */
    private function assertIndependentRedirects(string $key, array $definition): void
    {
        foreach ((array) config('sso-clients.local', []) as $otherKey => $other) {
            if ($otherKey === $key || ! is_array($other) || ($other['enabled'] ?? false) !== true) {
                continue;
            }

            $overlap = array_intersect($definition['redirect_uris'], (array) ($other['redirect_uris'] ?? []));
            if ($overlap !== []) {
                throw new InvalidArgumentException('Each OIDC client must have its own exact redirect URI.');
            }
        }
    }
}
