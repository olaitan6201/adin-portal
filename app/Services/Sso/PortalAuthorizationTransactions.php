<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Services\AuthorizationTransactions;
use Illuminate\Http\Request;

class PortalAuthorizationTransactions extends AuthorizationTransactions
{
    public function create(
        Request $request,
        array $authorization,
        array $requirements,
        bool $redirectUriProvided,
    ): string {
        $requirements['max_age'] = app(StudentSessionPolicy::class)
            ->effectiveMaxAge($requirements['max_age'] ?? null);

        return parent::create($request, $authorization, $requirements, $redirectUriProvided);
    }
}
