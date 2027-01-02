<?php

namespace App\Http\Middleware;

use Admin9\OidcServer\Http\Middleware\EnforceAuthorizationPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PortalAuthorizationPolicy extends EnforceAuthorizationPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            ! $request->isMethod('HEAD')
            && $request->route()?->getActionMethod() === 'issueToken'
            && $request->input('grant_type') !== 'authorization_code'
        ) {
            return response()->json(['error' => 'unsupported_grant_type'], 400);
        }

        return parent::handle($request, $next);
    }
}
