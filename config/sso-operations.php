<?php

declare(strict_types=1);

return [
    'eligibility' => [
        'attempts' => (int) env('SSO_ELIGIBILITY_ATTEMPTS', 2),
        'retry_delay_ms' => (int) env('SSO_ELIGIBILITY_RETRY_DELAY_MS', 100),
        'timeout_ms' => (int) env('SSO_ELIGIBILITY_TIMEOUT_MS', 500),
    ],
    'audit' => [
        'retention_days' => (int) env('SSO_AUDIT_RETENTION_DAYS', 90),
    ],
    'alerts' => [
        'route' => env('SSO_ALERT_ROUTE', 'sso-log'),
        'responsible_responder' => env('SSO_RESPONSIBLE_RESPONDER', 'E-Portal operations on-call'),
        'dependency_failure_threshold' => (int) env('SSO_ALERT_DEPENDENCY_THRESHOLD', 1),
        'token_exchange_failure_threshold' => (int) env('SSO_ALERT_TOKEN_FAILURE_THRESHOLD', 5),
        'authorization_denial_threshold' => (int) env('SSO_ALERT_DENIAL_THRESHOLD', 20),
    ],
];
