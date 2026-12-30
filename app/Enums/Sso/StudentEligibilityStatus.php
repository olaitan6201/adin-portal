<?php

namespace App\Enums\Sso;

enum StudentEligibilityStatus: string
{
    case Eligible = 'eligible';
    case Denied = 'denied';
    case TemporaryUnavailable = 'temporary_unavailable';
}
