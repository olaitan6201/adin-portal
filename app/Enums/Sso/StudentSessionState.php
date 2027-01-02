<?php

namespace App\Enums\Sso;

enum StudentSessionState: string
{
    case Active = 'active';
    case IdleExpired = 'idle_expired';
    case AbsoluteExpired = 'absolute_expired';
    case Revoked = 'revoked';
}
