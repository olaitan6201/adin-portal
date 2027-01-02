<?php

namespace App\Services\Sso;

use Laravel\Passport\Client;

final readonly class ClientRegistration
{
    public function __construct(
        public Client $client,
        public bool $created,
        public ?string $plainSecret,
    ) {}
}
