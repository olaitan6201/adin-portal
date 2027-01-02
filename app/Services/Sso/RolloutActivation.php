<?php

namespace App\Services\Sso;

final readonly class RolloutActivation
{
    private function __construct(
        public bool $allowed,
        public ?string $applicationKey,
        public ?string $entryUrl,
        public ?string $label,
        public ?string $reason,
    ) {}

    public static function allowed(string $applicationKey, string $entryUrl, string $label): self
    {
        return new self(true, $applicationKey, $entryUrl, $label, null);
    }

    public static function denied(?string $applicationKey, string $reason): self
    {
        return new self(false, $applicationKey, null, null, $reason);
    }
}
