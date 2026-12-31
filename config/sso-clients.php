<?php

return [
    'lms' => [
        'enabled' => true,
        'name' => env('OIDC_LMS_CLIENT_NAME'),
        'confidential' => true,
        'redirect_uris' => [env('OIDC_LMS_REDIRECT_URI')],
        'post_logout_redirect_uris' => [],
        'grant_types' => ['authorization_code'],
        'scopes' => ['openid'],
    ],
];
