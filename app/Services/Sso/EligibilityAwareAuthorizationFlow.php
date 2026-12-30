<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Contracts\AuthenticationRecorder;
use Admin9\OidcServer\Services\AuthorizationContext;
use Admin9\OidcServer\Services\AuthorizationFlow;
use Admin9\OidcServer\Services\AuthorizationTransactions;
use Admin9\OidcServer\Services\OidcAuthorizationServer;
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
        if (! $user instanceof User) {
            return parent::deny($request, $id);
        }

        $authenticatedAt = (int) ($tx['authentication_snapshot']['auth_time'] ?? 0);
        if (app(StudentSessionRevocationService::class)->isRevokedAt($user, $authenticatedAt)) {
            return parent::deny($request, $id);
        }

        $eligibility = app(StudentEligibilityService::class)->evaluate($user);
        if ($eligibility->status === StudentEligibilityStatus::Denied) {
            return parent::deny($request, $id);
        }
        if ($eligibility->status === StudentEligibilityStatus::TemporaryUnavailable) {
            $this->eligibilityTransactions->finish($request, $id, 'failed');

            return parent::error(
                $tx['authorization'],
                'temporarily_unavailable',
                'Student eligibility is temporarily unavailable.'
            );
        }

        return parent::advance($request, $id, $approved);
    }
}
