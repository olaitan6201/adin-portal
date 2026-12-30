<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Services\OidcAuthorizationServer;
use Admin9\OidcServer\Services\PassportKeys;
use Admin9\OidcServer\Services\TokenResponseType;
use DateInterval;
use Laravel\Passport\Bridge;
use Laravel\Passport\Passport;

class PortalAuthorizationServer extends OidcAuthorizationServer
{
    public function __construct(PassportKeys $keys, TokenResponseType $response)
    {
        parent::__construct($keys, $response);

        $this->enabledGrantTypes = [];
        $this->grantTypeAccessTokenTTL = [];

        $code = new PortalAuthCodeGrant(
            app(Bridge\AuthCodeRepository::class),
            app(Bridge\RefreshTokenRepository::class),
            new DateInterval('PT10M'),
        );
        $code->setRefreshTokenTTL(Passport::refreshTokensExpireIn());
        $this->enableGrantType($code, Passport::tokensExpireIn());
    }
}
