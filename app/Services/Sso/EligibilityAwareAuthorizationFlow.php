<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Contracts\AuthenticationRecorder;
use Admin9\OidcServer\Services\AuthorizationContext;
use Admin9\OidcServer\Services\AuthorizationFlow;
use Admin9\OidcServer\Services\AuthorizationTransactions;
use Admin9\OidcServer\Services\OidcAuthorizationServer;
use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Enums\Sso\StudentEligibilityStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EligibilityAwareAuthorizationFlow extends AuthorizationFlow
{
    public function __construct(
        OidcAuthorizationServer $server,
        private AuthorizationTransactions $eligibilityTransactions,
        AuthorizationContext $contexts,
        AuthenticationRecorder $recorder,
        private SsoAuditRecorder $audit,
        private ApplicationRolloutPolicy $rollout,
    ) {
        parent::__construct($server, $eligibilityTransactions, $contexts, $recorder);
    }

    public function advance(Request $request, string $id, bool $approved = false): Response
    {
        $tx = $this->eligibilityTransactions->get($request, $id);
        $this->registration($tx);
        $this->eligibilityTransactions->assertSnapshot($request, $tx);
        if ($this->eligibilityTransactions->expiredAuthentication($tx)) {
            return parent::advance($request, $id, $approved);
        }

        $authUser = Auth::guard($tx['guard'])->user();
        $user = $authUser instanceof User ? User::query()->find($authUser->getKey()) : null;
        $clientId = $this->clientId($tx);
        $expectedSubject = is_string($tx['expected_subject'] ?? null) ? $tx['expected_subject'] : null;
        if (! $user instanceof User) {
            $this->audit->record(SsoAuditEventType::AuthorizationDenied, SsoAuditOutcome::Denied, $expectedSubject, $clientId, 'subject_unavailable');

            return parent::deny($request, $id);
        }

        $subject = $user->getOidcSubject();
        $authenticatedAt = (int) ($tx['authentication_snapshot']['auth_time'] ?? 0);
        if (app(StudentSessionRevocationService::class)->isRevokedAt($user, $authenticatedAt)) {
            $this->audit->record(SsoAuditEventType::AuthorizationDenied, SsoAuditOutcome::Denied, $subject, $clientId, 'session_revoked');

            return parent::deny($request, $id);
        }

        $eligibility = app(StudentEligibilityService::class)->evaluate($user);
        if ($eligibility->status === StudentEligibilityStatus::Denied) {
            $this->audit->record(SsoAuditEventType::AuthorizationDenied, SsoAuditOutcome::Denied, $subject, $clientId, 'eligibility_denied');

            return parent::deny($request, $id);
        }
        if ($eligibility->status === StudentEligibilityStatus::TemporaryUnavailable) {
            $this->audit->record(SsoAuditEventType::AuthorizationUnavailable, SsoAuditOutcome::Unavailable, $subject, $clientId, 'eligibility_source_unavailable');
            $this->eligibilityTransactions->finish($request, $id, 'failed');

            return parent::error(
                $tx['authorization'],
                'temporarily_unavailable',
                'Student eligibility is temporarily unavailable.'
            );
        }

        $activation = $this->rollout->activateForClient(
            $clientId ?? '',
            $eligibility->identity?->cohortId,
        );
        if (! $activation->allowed) {
            $this->audit->record(
                SsoAuditEventType::AuthorizationDenied,
                SsoAuditOutcome::Denied,
                $subject,
                $clientId,
                $activation->reason ?? 'application_not_enabled',
            );

            return parent::deny($request, $id);
        }

        $response = parent::advance($request, $id, $approved);
        if ($approved && $response->isRedirection()) {
            $this->audit->record(SsoAuditEventType::AuthorizationIssued, SsoAuditOutcome::Success, $subject, $clientId, 'authorization_code_issued');
        }

        return $response;
    }

    public function deny(Request $request, string $id): Response
    {
        $tx = $this->eligibilityTransactions->get($request, $id);
        $subject = is_string($tx['expected_subject'] ?? null) ? $tx['expected_subject'] : null;
        $response = parent::deny($request, $id);
        $this->audit->record(SsoAuditEventType::AuthorizationDenied, SsoAuditOutcome::Denied, $subject, $this->clientId($tx), 'consent_denied');

        return $response;
    }

    private function clientId(array $tx): ?string
    {
        $clientId = $tx['authorization']['client_id'] ?? null;

        return is_string($clientId) && $clientId !== '' ? $clientId : null;
    }
}
