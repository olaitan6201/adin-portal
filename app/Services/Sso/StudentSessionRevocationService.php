<?php

namespace App\Services\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Enums\UserRole;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StudentSessionRevocationService
{
    public function __construct(private SsoAuditRecorder $audit) {}

    public function revoke(User $user): void
    {
        $this->revokeById((int) $user->getKey());
    }

    public function revokeById(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }

        return DB::transaction(function () use ($userId): bool {
            $student = User::query()
                ->where('role', UserRole::STUDENT->value)
                ->lockForUpdate()
                ->find($userId, ['id', 'sso_sessions_revoked_at', 'remember_token']);

            if ($student === null) {
                return false;
            }

            $cutoff = now()->startOfSecond();
            if ($student->sso_sessions_revoked_at?->gte($cutoff)) {
                if ($student->remember_token === null) {
                    return true;
                }

                $cutoff = $student->sso_sessions_revoked_at;
            }

            DB::table('users')
                ->where('id', $userId)
                ->where('role', UserRole::STUDENT->value)
                ->update(['sso_sessions_revoked_at' => $cutoff, 'remember_token' => null]);

            $this->audit->record(
                SsoAuditEventType::SecurityEvent,
                SsoAuditOutcome::Success,
                $student->getOidcSubject(),
                null,
                'session_revoked',
            );

            return true;
        });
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
