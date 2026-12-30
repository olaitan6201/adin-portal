<?php

namespace App\Enums\Sso;

enum SsoAuditOutcome: string
{
    case Success = 'success';
    case Denied = 'denied';
    case Failure = 'failure';
    case Unavailable = 'unavailable';
    case Changed = 'changed';
}
