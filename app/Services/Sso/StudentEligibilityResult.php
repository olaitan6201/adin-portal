<?php

namespace App\Services\Sso;

use App\Enums\Sso\StudentEligibilityReason;
use App\Enums\Sso\StudentEligibilityStatus;

final readonly class StudentEligibilityResult
{
    private function __construct(
        public StudentEligibilityStatus $status,
        public ?StudentIdentity $identity = null,
        public ?StudentEligibilityReason $reason = null,
    ) {}

    public static function eligible(StudentIdentity $identity): self
    {
        return new self(StudentEligibilityStatus::Eligible, $identity);
    }

    public static function denied(StudentEligibilityReason $reason): self
    {
        return new self(StudentEligibilityStatus::Denied, null, $reason);
    }

    public static function temporaryUnavailable(): self
    {
        return new self(StudentEligibilityStatus::TemporaryUnavailable);
    }

    public function isEligible(): bool
    {
        return $this->status === StudentEligibilityStatus::Eligible;
    }
}
