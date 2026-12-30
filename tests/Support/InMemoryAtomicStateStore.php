<?php

namespace Tests\Support;

use Admin9\OidcServer\Contracts\AtomicStateStore;

class InMemoryAtomicStateStore implements AtomicStateStore
{
    /** @var array<string, array{value: string, expires_at: int}> */
    private array $entries = [];

    public function create(string $key, string $value, int $seconds): bool
    {
        $this->purgeExpired();
        if (array_key_exists($key, $this->entries)) {
            return false;
        }
        $this->entries[$key] = ['value' => $value, 'expires_at' => time() + $seconds];

        return true;
    }

    public function read(string $key): ?string
    {
        $this->purgeExpired();

        return $this->entries[$key]['value'] ?? null;
    }

    public function replace(string $key, string $expected, string $value, int $seconds): bool
    {
        $this->purgeExpired();
        if (! array_key_exists($key, $this->entries) || $this->entries[$key]['value'] !== $expected) {
            return false;
        }
        $this->entries[$key] = ['value' => $value, 'expires_at' => time() + $seconds];

        return true;
    }

    private function purgeExpired(): void
    {
        $now = time();
        $this->entries = array_filter(
            $this->entries,
            fn (array $entry): bool => $entry['expires_at'] > $now,
        );
    }
}
