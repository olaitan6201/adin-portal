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
        $config = parent::getJwtConfig();
        // Match the key identifier published by the provider package's JWKS endpoint.
        $kid = substr(hash('sha256', $config->verificationKey()->contents()), 0, 16);

        return $config->withBuilderFactory(
            static fn (): Builder => Builder::new(new JoseEncoder, ChainedFormatter::withUnixTimestampDates())
                ->withHeader('kid', $kid),
        );
    }
}
