<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Services\Sso\OidcChallengeSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectAuthenticatedUnlessOidc
{
    public function __construct(
        private OidcChallengeSession $challenges,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        if ($this->challenges->pending($request) !== null) {
            return $next($request);
        }

        $user = Auth::user();

        if ($user->role === UserRole::STUDENT) {
            return redirect()->route('student.dashboard');
        }

        if ($user->role === UserRole::APPLICANT) {
            return redirect()->route('applicant.dashboard');
        }

        if ($user->role?->isStaff()) {
            return redirect($user->role->dashboardRoute());
        }

        return redirect()->route('home');
    }
}
