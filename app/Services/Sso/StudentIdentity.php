<?php

namespace App\Services\Sso;

final readonly class StudentIdentity
{
    public function __construct(
        public int $userId,
        public int $studentRecordId,
        public ?int $cohortId = null,
    ) {}
}
