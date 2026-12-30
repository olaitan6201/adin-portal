<?php

namespace App\Services\Sso;

use InvalidArgumentException;

class ClientRegistrationPolicy
{
    private const LOCAL_HOSTS = ['localhost', '127.0.0.1', '::1'];

    /**
     * @return array{key: string, name: string, redirect_uris: list<string>, post_logout_redirect_uris: list<string>, grant_types: list<string>, scopes: list<string>}
     */
    public function definition(string $key, ?string $environment = null): array
    {
        $environment ??= (string) config('app.env');
        $allowed = (array) config('sso-clients.allowed_environments', []);

        if (! in_array($environment, $allowed, true)) {
            throw new InvalidArgumentException('Client registration is only enabled in approved nonproduction environments.');
        }

        $definitions = (array) config('sso-clients.local', []);
        $definition = $definitions[$key] ?? null;

        if (! is_array($definition)) {
            throw new InvalidArgumentException("Unknown local SSO client [{$key}].");
        }

        if (($definition['enabled'] ?? false) !== true) {
            throw new InvalidArgumentException("Local SSO client [{$key}] is planned or disabled and cannot be registered.");
        }

        if (($definition['template_only'] ?? false) !== false) {
            throw new InvalidArgumentException("Local SSO client [{$key}] is a template only and cannot be registered.");
        }

        if (($definition['confidential'] ?? false) !== true) {
            throw new InvalidArgumentException('OIDC clients must be confidential applications.');
        }

        $name = trim((string) ($definition['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('OIDC client registration requires a name.');
        }

        $redirectUris = $this->uris($definition['redirect_uris'] ?? null, $environment);
        if ($redirectUris === []) {
            throw new InvalidArgumentException('OIDC client registration requires at least one exact redirect URI.');
        }

        $postLogoutUris = $this->uris($definition['post_logout_redirect_uris'] ?? [], $environment);
        if (($definition['grant_types'] ?? null) !== ['authorization_code']) {
            throw new InvalidArgumentException('OIDC clients may only use the authorization_code grant.');
        }

        if (($definition['scopes'] ?? null) !== ['openid']) {
            throw new InvalidArgumentException('OIDC clients may only request the openid scope.');
        }

        return [
            'key' => $key,
            'name' => $name,
            'redirect_uris' => $redirectUris,
            'post_logout_redirect_uris' => $postLogoutUris,
            'grant_types' => ['authorization_code'],
            'scopes' => ['openid'],
        ];
    }

    /**
     * @return list<string>
     */
    private function uris(mixed $uris, string $environment): array
    {
        if (! is_array($uris)) {
            throw new InvalidArgumentException('Registered URIs must be an array.');
        }

        $normalized = [];

        foreach ($uris as $uri) {
            if (! is_string($uri) || $uri === '' || trim($uri) !== $uri || str_contains($uri, '*')) {
                throw new InvalidArgumentException('Registered URIs must be exact strings without wildcards.');
            }

            $parts = parse_url($uri);
            if (
                $parts === false
                || ! isset($parts['scheme'], $parts['host'], $parts['path'])
                || $parts['path'] === '/'
                || isset($parts['user'])
                || isset($parts['pass'])
                || isset($parts['fragment'])
                || str_contains($uri, '#')
            ) {
                throw new InvalidArgumentException('Registered URIs must be full callback URLs with an explicit path.');
            }

            $scheme = strtolower($parts['scheme']);
            $host = strtolower($parts['host']);

            if (! in_array($scheme, ['http', 'https'], true)) {
                throw new InvalidArgumentException('Registered URIs must use HTTP or HTTPS.');
            }

            if ($scheme === 'http' && (! in_array($host, self::LOCAL_HOSTS, true) || ! in_array($environment, ['local', 'testing'], true))) {
                throw new InvalidArgumentException('HTTP callback URIs are allowed only for localhost in approved nonproduction environments.');
            }

            if (! str_starts_with($uri, $scheme.'://')) {
                throw new InvalidArgumentException('Registered URIs must be absolute.');
            }

            $normalized[] = $uri;
        }

        if (count($normalized) !== count(array_unique($normalized))) {
            throw new InvalidArgumentException('Registered URIs must not contain duplicates.');
        }

        return array_values($normalized);
    }
}
