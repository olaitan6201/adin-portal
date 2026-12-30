<?php

namespace Tests\Support;

use App\Models\User;
use Laravel\Passport\Client;

trait ObtainsOidcAuthorizationCode
{
    protected function obtainAuthorizationCode(
        Client $client,
        User $user,
        string $redirectUri,
        string $verifier,
    ): string {
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));
        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $query = $this->authorizationQuery($client, $redirectUri, $verifier, $state, $nonce);
        $consent = $this->get('/oauth/authorize?'.http_build_query($query));
        $consent->assertOk();
        $approval = $this->approveConsent($consent);
        $approval->assertRedirect();
        $location = (string) $approval->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $callback);
        $this->assertSame($state, $callback['state'] ?? null);
        $this->assertNotEmpty($callback['code'] ?? null);

        return (string) $callback['code'];
    }
}
