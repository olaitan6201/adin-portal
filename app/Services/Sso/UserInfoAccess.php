<?php

namespace App\Services\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Enums\Sso\StudentEligibilityStatus;
use App\Enums\Sso\UserInfoDenial;
use App\Models\User;

class UserInfoAccess
{
    public function __construct(
        private StudentSessionRevocationService $revocation,
        private StudentEligibilityService $eligibility,
        private ApplicationRolloutPolicy $rollout,
        private SsoAuditRecorder $audit,
    ) {}

    public function evaluate(mixed $user): ?UserInfoDenial
    {
        if (! $user instanceof User) {
            return $this->deny(UserInfoDenial::UnsupportedSubject);
        }

        $subject = $user->getOidcSubject();
        $clientId = $this->clientId($user);

        if ($this->revocation->isTokenRevoked($user, $user->token()?->created_at)) {
            return $this->deny(UserInfoDenial::SessionRevoked, $subject, $clientId);
        }

        $eligibility = $this->eligibility->evaluate($user);
        if ($eligibility->status === StudentEligibilityStatus::Denied) {
            return $this->deny(UserInfoDenial::EligibilityDenied, $subject, $clientId);
        }

        if ($eligibility->status === StudentEligibilityStatus::TemporaryUnavailable) {
            return $this->deny(UserInfoDenial::EligibilityUnavailable, $subject, $clientId);
        }

        $activation = $this->rollout->activateForClient($clientId ?? '', $eligibility->identity?->cohortId);
        if (! $activation->allowed) {
            return $this->deny(UserInfoDenial::ApplicationNotEnabled, $subject, $clientId, $activation->reason);
        }

        return null;
    }

    public function recordSuccess(User $user): void
    {
        $this->audit->record(
            SsoAuditEventType::UserInfoAccessed,
            SsoAuditOutcome::Success,
            $user->getOidcSubject(),
            $this->clientId($user),
            'userinfo',
            ['scope_count' => count($user->token()?->scopes ?? ['openid'])],
        );
    }

    private function deny(
        UserInfoDenial $denial,
        ?string $subject = null,
        ?string $clientId = null,
        ?string $reason = null,
    ): UserInfoDenial {
        $this->audit->record(
            SsoAuditEventType::UserInfoDenied,
            $denial === UserInfoDenial::EligibilityUnavailable ? SsoAuditOutcome::Unavailable : SsoAuditOutcome::Denied,
            $subject,
            $clientId,
            $reason ?? $denial->value,
        );

        return $denial;
    }

    private function clientId(User $user): ?string
    {
        $clientId = $user->token()?->client_id;

        return is_string($clientId) && $clientId !== '' ? $clientId : null;
    }
}
