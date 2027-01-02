<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Authentication\ReauthenticationChallenge;
use Admin9\OidcServer\Contracts\ReauthenticationHandler;
use Admin9\OidcServer\Contracts\ReauthenticationService;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalReauthenticationHandler implements ReauthenticationHandler
{
    public function __construct(
        private OidcChallengeSession $challenges,
    ) {}

    public function redirect(Request $request, ReauthenticationChallenge $challenge): RedirectResponse
    {
        $user = Auth::guard($challenge->guard)->user();

        if ($user instanceof User && ! $user->hasRole(UserRole::STUDENT)) {
            $this->challenges->forget($request);

            return app(ReauthenticationService::class)->cancel($request, $challenge);
        }

        $this->challenges->put($request, $challenge);

        return redirect()->route('login')
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
