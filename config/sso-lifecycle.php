<?php

return [
    'student_session' => [
        'idle_minutes' => (int) env('SSO_STUDENT_IDLE_MINUTES', 30),
        'absolute_minutes' => (int) env('SSO_STUDENT_ABSOLUTE_MINUTES', 480),
    ],
    'authentication' => [
        'max_age_minutes' => (int) env('SSO_AUTH_MAX_AGE_MINUTES', 15),
    ],
];
