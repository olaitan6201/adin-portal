<?php

namespace App\Http\Controllers\Sso;

use Admin9\OidcServer\Http\Controllers\OidcController;
use App\Enums\Sso\StudentEligibilityStatus;
use App\Models\User;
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
        if ($user !== null) {
            if (! $user instanceof User) {
                return $this->userinfoError('access_denied', 'Student eligibility is not approved.', 403);
            }

            if (app(StudentSessionRevocationService::class)->isTokenRevoked($user, $user->token()?->created_at)) {
                return $this->userinfoError('access_denied', 'Student session has been revoked.', 403);
            }

            $eligibility = app(StudentEligibilityService::class)->evaluate($user);
            if ($eligibility->status === StudentEligibilityStatus::Denied) {
                return $this->userinfoError('access_denied', 'Student eligibility is not approved.', 403);
            }
            if ($eligibility->status === StudentEligibilityStatus::TemporaryUnavailable) {
                return $this->userinfoError(
                    'temporarily_unavailable',
                    'Student eligibility is temporarily unavailable.',
                    503
                );
            }
        }

        return parent::userinfo($request);
    }

    private function userinfoError(string $error, string $description, int $status): JsonResponse
    {
        return response()->json([
            'error' => $error,
            'error_description' => $description,
        ], $status);
    }
}
