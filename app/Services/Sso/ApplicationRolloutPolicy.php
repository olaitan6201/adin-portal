<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Models\OidcClient;

class ApplicationRolloutPolicy
{
    private const LOCAL_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

    public function activateForClient(string $clientId, ?int $cohortId): RolloutActivation
    {
        return $this->activateForApplication($this->applicationForClient($clientId), $cohortId);
    }

    public function activateForApplication(?string $applicationKey, ?int $cohortId): RolloutActivation
    {
        if ($applicationKey === null) {
            return RolloutActivation::denied(null, 'application_not_enabled');
        }

        $definition = config('sso-rollout.applications.'.$applicationKey);
        if (
            ! is_array($definition)
            || ($definition['implemented'] ?? false) !== true
            || ($definition['enabled'] ?? false) !== true
        ) {
            return RolloutActivation::denied($applicationKey, 'application_not_enabled');
        }

        $cohortIds = $definition['cohort_ids'] ?? null;
        if (
            $cohortId === null
            || ! is_array($cohortIds)
            || ! array_is_list($cohortIds)
            || ! array_all($cohortIds, static fn (mixed $id): bool => is_int($id) && $id > 0)
            || ! in_array($cohortId, $cohortIds, true)
        ) {
            return RolloutActivation::denied($applicationKey, 'cohort_not_enabled');
        }

        $entryUrl = $this->approvedEntryUrl($definition['entry_url'] ?? null);
        if ($entryUrl === null) {
            return RolloutActivation::denied($applicationKey, 'entry_destination_invalid');
        }

        return RolloutActivation::allowed(
            $applicationKey,
            $entryUrl,
            (string) ($definition['label'] ?? $applicationKey),
        );
    }

    public function applicationForClient(string $clientId): ?string
    {
        $modelClass = (string) config('oidc-server.client_model', OidcClient::class);
        $client = $clientId !== '' ? $modelClass::query()->find($clientId) : null;
        if ($client?->revoked !== false || (string) $client->getKey() !== $clientId) {
            return null;
        }

        $match = null;
        foreach ((array) config('sso-rollout.applications', []) as $key => $definition) {
            if (! is_array($definition)) {
                continue;
            }

            $clientIds = $definition['client_ids'] ?? [];
            $clientNames = $definition['client_names'] ?? [];
            $matches = $clientIds !== []
                ? is_array($clientIds) && in_array($clientId, $clientIds, true)
                : $this->isDevelopment() && is_array($clientNames) && in_array($client->name, $clientNames, true);

            if (! $matches) {
                continue;
            }

            if ($match !== null) {
                return null;
            }

            $match = (string) $key;
        }

        return $match;
    }

    private function isDevelopment(): bool
    {
        return in_array(config('app.env'), ['local', 'testing'], true);
    }

    private function approvedEntryUrl(mixed $url): ?string
    {
        if (
            ! is_string($url)
            || preg_match('/[\x00-\x20\x7f\\\\]/', $url)
            || filter_var($url, FILTER_VALIDATE_URL) === false
        ) {
            return null;
        }

        $parts = parse_url($url);
        if (
            $parts === false
            || ! isset($parts['scheme'], $parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        if (! in_array($scheme, ['http', 'https'], true) || ! str_starts_with($url, $scheme.'://')) {
            return null;
        }

        if ($scheme === 'http' && (! $this->isDevelopment() || ! in_array($host, self::LOCAL_HOSTS, true))) {
            return null;
        }

        return $url;
    }
}
