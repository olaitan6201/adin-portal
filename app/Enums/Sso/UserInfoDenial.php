<?php

namespace App\Enums\Sso;

enum UserInfoDenial: string
{
    case UnsupportedSubject = 'unsupported_subject';
    case SessionRevoked = 'session_revoked';
    case EligibilityDenied = 'eligibility_denied';
    case EligibilityUnavailable = 'eligibility_source_unavailable';
    case ApplicationNotEnabled = 'application_not_enabled';
}
