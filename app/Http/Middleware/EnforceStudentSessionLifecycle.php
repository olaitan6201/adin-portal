<?php

namespace App\Http\Middleware;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Enums\Sso\StudentEligibilityStatus;
use App\Enums\Sso\StudentSessionState;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\Sso\SsoAuditRecorder;
use App\Services\Sso\StudentEligibilityService;
use App\Services\Sso\StudentIdentity;
use App\Services\Sso\StudentSessionLifecycle;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceStudentSessionLifecycle
{
    public function __construct(
        private StudentSessionLifecycle $lifecycle,
        private StudentEligibilityService $eligibility,
        private SsoAuditRecorder $audit,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('logout') || $request->is('oauth/logout*') || ! Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        if (! $user instanceof User || $user->role !== UserRole::STUDENT) {
            return $next($request);
        }

        $freshUser = User::query()->find($user->getKey());
        if (! $freshUser instanceof User || $freshUser->role !== UserRole::STUDENT) {
            $this->auditTermination($freshUser instanceof User ? $freshUser : $user, 'account_unavailable');
            $this->endSession($request);

            return redirect()->route('login');
        }

        $this->lifecycle->initialize($request);
        $state = $this->lifecycle->inspect($request, $freshUser);

        if ($state !== StudentSessionState::Active) {
            $this->auditTermination($freshUser, $state->value);
            $this->endSession($request);

            return redirect()->route('login');
        }

        if (! $request->is('oauth/*')) {
            $eligibility = $this->eligibility->evaluate($freshUser);

            if ($eligibility->status === StudentEligibilityStatus::Denied) {
                $this->auditTermination($freshUser, 'eligibility_denied');
                $this->endSession($request);

                return redirect()->route('login');
            }

            if ($eligibility->status === StudentEligibilityStatus::TemporaryUnavailable) {
                return response('Student eligibility is temporarily unavailable.', 503);
            }

            $request->attributes->set(StudentIdentity::class, $eligibility->identity);
        }

        $this->lifecycle->touch($request);

        return $next($request);
    }

    private function auditTermination(User $user, string $reason): void
    {
        $this->audit->record(
            SsoAuditEventType::SessionTerminated,
            SsoAuditOutcome::Success,
            $user->getOidcSubject(),
            null,
            $reason,
        );
    }

    private function endSession(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
