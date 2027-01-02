<?php

namespace App\Http\Controllers\Sso;

use Admin9\OidcServer\Http\Controllers\OidcController;
use Admin9\OidcServer\Services\ClaimsService;
use App\Enums\Sso\UserInfoDenial;
use App\Services\Sso\UserInfoAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalOidcController extends OidcController
{
    public function __construct(
        ClaimsService $claimsService,
        private UserInfoAccess $userInfoAccess,
    ) {
        parent::__construct($claimsService);
    }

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
        if ($user === null) {
            return parent::userinfo($request);
        }

        $denial = $this->userInfoAccess->evaluate($user);
        if ($denial !== null) {
            return $this->userinfoError($denial);
        }

        $response = parent::userinfo($request);
        $this->userInfoAccess->recordSuccess($user);

        return $response;
    }

    private function userinfoError(UserInfoDenial $denial): JsonResponse
    {
        $unavailable = $denial === UserInfoDenial::EligibilityUnavailable;
        $description = match ($denial) {
            UserInfoDenial::UnsupportedSubject, UserInfoDenial::EligibilityDenied => 'Student eligibility is not approved.',
            UserInfoDenial::SessionRevoked => 'Student session has been revoked.',
            UserInfoDenial::EligibilityUnavailable => 'Student eligibility is temporarily unavailable.',
            UserInfoDenial::ApplicationNotEnabled => 'Student application access is not enabled.',
        };

        return response()->json([
            'error' => $unavailable ? 'temporarily_unavailable' : 'access_denied',
            'error_description' => $description,
        ], $unavailable ? 503 : 403);
    }
}
