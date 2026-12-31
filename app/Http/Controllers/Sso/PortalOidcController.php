<?php

namespace App\Http\Controllers\Sso;

use Admin9\OidcServer\Http\Controllers\OidcController;
use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Enums\Sso\StudentEligibilityStatus;
use App\Models\User;
use App\Services\Sso\ApplicationRolloutPolicy;
use App\Services\Sso\SsoAuditRecorder;
use App\Services\Sso\StudentEligibilityService;
use App\Services\Sso\StudentSessionRevocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalOidcController extends OidcController
{
    public function discovery(): JsonResponse
    {
        $response = parent::discovery();
        $payload = $response->getData(true);
        $payload['grant_types_supported'] = ['authorization_code'];

        return response()->json($payload)
            ->header('Content-Type', 'application/json')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function userinfo(Request $request): JsonResponse
    {
        $user = $request->user();
        $audit = app(SsoAuditRecorder::class);

        if ($user !== null) {
            if (! $user instanceof User) {
                $audit->record(SsoAuditEventType::UserInfoDenied, SsoAuditOutcome::Denied, null, null, 'unsupported_subject');

                return $this->userinfoError('access_denied', 'Student eligibility is not approved.', 403);
            }

            $subject = $user->getOidcSubject();
            $clientId = $this->clientId($user);

            if (app(StudentSessionRevocationService::class)->isTokenRevoked($user, $user->token()?->created_at)) {
                $audit->record(SsoAuditEventType::UserInfoDenied, SsoAuditOutcome::Denied, $subject, $clientId, 'session_revoked');

                return $this->userinfoError('access_denied', 'Student session has been revoked.', 403);
            }

            $eligibility = app(StudentEligibilityService::class)->evaluate($user);
            if ($eligibility->status === StudentEligibilityStatus::Denied) {
                $audit->record(SsoAuditEventType::UserInfoDenied, SsoAuditOutcome::Denied, $subject, $clientId, 'eligibility_denied');

                return $this->userinfoError('access_denied', 'Student eligibility is not approved.', 403);
            }
            if ($eligibility->status === StudentEligibilityStatus::TemporaryUnavailable) {
                $audit->record(SsoAuditEventType::UserInfoDenied, SsoAuditOutcome::Unavailable, $subject, $clientId, 'eligibility_source_unavailable');

                return $this->userinfoError(
                    'temporarily_unavailable',
                    'Student eligibility is temporarily unavailable.',
                    503
                );
            }

            $activation = app(ApplicationRolloutPolicy::class)->activateForClient(
                $clientId ?? '',
                $eligibility->identity?->cohortId,
            );
            if (! $activation->allowed) {
                $audit->record(
                    SsoAuditEventType::UserInfoDenied,
                    SsoAuditOutcome::Denied,
                    $subject,
                    $clientId,
                    $activation->reason ?? 'application_not_enabled',
                );

                return $this->userinfoError('access_denied', 'Student application access is not enabled.', 403);
            }

            $response = parent::userinfo($request);
            $audit->record(
                SsoAuditEventType::UserInfoAccessed,
                SsoAuditOutcome::Success,
                $subject,
                $clientId,
                'userinfo',
                ['scope_count' => count($user->token()?->scopes ?? ['openid'])],
            );

            return $response;
        }

        return parent::userinfo($request);
    }

    private function clientId(User $user): ?string
    {
        $clientId = $user->token()?->client_id;

        return is_string($clientId) && $clientId !== '' ? $clientId : null;
    }

    private function userinfoError(string $error, string $description, int $status): JsonResponse
    {
        return response()->json([
            'error' => $error,
            'error_description' => $description,
        ], $status);
    }
}
