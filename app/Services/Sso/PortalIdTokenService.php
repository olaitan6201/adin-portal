<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Services\IdTokenService;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Encoding\ChainedFormatter;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Builder;

final class PortalIdTokenService extends IdTokenService
{
    protected function getJwtConfig(): Configuration
    {
        // The institutional client requires whole-second NumericDate claims.
        return parent::getJwtConfig()->withBuilderFactory(
            static fn (): Builder => Builder::new(new JoseEncoder, ChainedFormatter::withUnixTimestampDates()),
        );
    }
}
