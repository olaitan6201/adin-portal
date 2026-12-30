<?php

namespace App\Services\Sso;

use App\Enums\Sso\StudentSessionState;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;

class StudentSessionLifecycle
{
    public const AUTHENTICATED_AT_KEY = 'sso.student.authenticated_at';

    public const LAST_ACTIVITY_AT_KEY = 'sso.student.last_activity_at';

    public function __construct(
        private StudentSessionPolicy $policy,
        private StudentSessionRevocationService $revocations,
    ) {}

    public function recordAuthentication(Request $request, User $user): void
    {
        if (! $request->hasSession() || $user->role !== UserRole::STUDENT) {
            return;
        }

        $now = now()->timestamp;
        $request->session()->put(self::AUTHENTICATED_AT_KEY, $now);
        $request->session()->put(self::LAST_ACTIVITY_AT_KEY, $now);
    }

    public function initialize(Request $request): void
    {
        $authenticatedAt = $request->session()->get(self::AUTHENTICATED_AT_KEY);

        if (! is_int($authenticatedAt)) {
            $now = now()->timestamp;
            $request->session()->put(self::AUTHENTICATED_AT_KEY, $now);
            $request->session()->put(self::LAST_ACTIVITY_AT_KEY, $now);

            return;
        }

        if (! is_int($request->session()->get(self::LAST_ACTIVITY_AT_KEY))) {
            $request->session()->put(self::LAST_ACTIVITY_AT_KEY, $authenticatedAt);
        }
    }

    public function inspect(Request $request, User $user): StudentSessionState
    {
        $authenticatedAt = $request->session()->get(self::AUTHENTICATED_AT_KEY);
        $lastActivityAt = $request->session()->get(self::LAST_ACTIVITY_AT_KEY);

        if (! is_int($authenticatedAt) || ! is_int($lastActivityAt)) {
            return StudentSessionState::Active;
        }

        if ($this->revocations->isRevokedAt($user, $authenticatedAt)) {
            return StudentSessionState::Revoked;
        }

        $now = now()->timestamp;

        if ($now - $authenticatedAt >= $this->policy->absoluteSeconds()) {
            return StudentSessionState::AbsoluteExpired;
        }

        if ($now - $lastActivityAt >= $this->policy->idleSeconds()) {
            return StudentSessionState::IdleExpired;
        }

        return StudentSessionState::Active;
    }

    public function touch(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->put(self::LAST_ACTIVITY_AT_KEY, now()->timestamp);
        }
    }

    public function clear(Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $request->session()->forget([
            self::AUTHENTICATED_AT_KEY,
            self::LAST_ACTIVITY_AT_KEY,
        ]);
    }
}
