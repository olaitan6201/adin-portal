<?php

namespace App\Services\Sso;

class StudentSessionPolicy
{
    public function idleSeconds(): int
    {
        $minutes = (int) config('sso-lifecycle.student_session.idle_minutes', 30);

        return max(1, min($minutes, 30) * 60);
    }

    public function absoluteSeconds(): int
    {
        $minutes = (int) config('sso-lifecycle.student_session.absolute_minutes', 480);

        return max(1, min($minutes, 480) * 60);
    }

    public function maxAuthenticationAgeSeconds(): int
    {
        $minutes = (int) config('sso-lifecycle.authentication.max_age_minutes', 15);

        return max(1, min($minutes, 15) * 60);
    }

    public function effectiveMaxAge(?int $requested): int
    {
        if ($requested === 0) {
            return 0;
        }

        $central = $this->maxAuthenticationAgeSeconds();

        return $requested === null ? $central : min(max(0, $requested), $central);
    }
}
