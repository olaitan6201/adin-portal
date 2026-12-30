<?php

namespace App\Services\Sso;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StudentSessionRevocationService
{
    public function revoke(User $user): void
    {
        DB::table('users')
            ->where('id', $user->getKey())
            ->update(['sso_sessions_revoked_at' => now()]);
    }

    public function isRevokedAt(User $user, int $authenticatedAt): bool
    {
        $revokedAt = $this->revokedAt($user);

        return $revokedAt !== null && $revokedAt->timestamp >= $authenticatedAt;
    }

    public function isTokenRevoked(User $user, ?CarbonInterface $issuedAt): bool
    {
        $revokedAt = $this->revokedAt($user);

        return $revokedAt !== null
            && $issuedAt !== null
            && $revokedAt->timestamp >= $issuedAt->timestamp;
    }

    private function revokedAt(User $user): ?Carbon
    {
        $value = DB::table('users')
            ->where('id', $user->getKey())
            ->value('sso_sessions_revoked_at');

        return $value === null ? null : Carbon::parse($value);
    }
}
