<?php

namespace App\Enums\Sso;

enum SsoAuditEventType: string
{
    case Login = 'login';
    case AuthorizationIssued = 'authorization_issued';
    case AuthorizationDenied = 'authorization_denied';
    case AuthorizationUnavailable = 'authorization_unavailable';
    case TokenExchanged = 'token_exchanged';
    case TokenExchangeFailed = 'token_exchange_failed';
    case UserInfoAccessed = 'userinfo_accessed';
    case UserInfoDenied = 'userinfo_denied';
    case SecurityEvent = 'security_event';
    case SessionTerminated = 'session_terminated';
    case Logout = 'logout';
    case ConfigurationChanged = 'configuration_changed';
    case DependencyFailure = 'dependency_failure';
}
