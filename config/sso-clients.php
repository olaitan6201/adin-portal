<?php

declare(strict_types=1);

return [
    'allowed_environments' => ['local', 'testing'],

    'local' => [
        'lms' => [
            'enabled' => true,
            'template_only' => false,
            'name' => 'Adin LMS (local)',
            'confidential' => true,
            'redirect_uris' => [
                'http://localhost:8000/integrations/oidc/callback',
            ],
            'post_logout_redirect_uris' => [],
            'grant_types' => ['authorization_code'],
            'scopes' => ['openid'],
        ],
        'elibrary' => [
            'enabled' => false,
            'template_only' => true,
            'name' => 'Adin E-Library (planned)',
            'confidential' => true,
            'redirect_uris' => [],
            'post_logout_redirect_uris' => [],
            'grant_types' => ['authorization_code'],
            'scopes' => ['openid'],
        ],
    ],

    'production_templates' => [
        'active' => false,
        'gated_by' => 'M-05 inactive deployment only; pilot activation requires subsequent G4 and separate written production change authorization',
        'rules' => [
            'confidential' => true,
            'grant_types' => ['authorization_code'],
            'scopes' => ['openid'],
            'pkce' => 'S256',
            'client_auth_methods' => ['client_secret_basic', 'client_secret_post'],
            'redirect_uri_policy' => 'exact HTTPS URI per client; no wildcards or host-only matching',
            'secret_ownership' => 'provider-controlled hashed client secret per client; provider signing private key never shared',
        ],
        'clients' => [
            'lms' => [
                'issuer' => 'https://eportal.adin-ou.edu.ng',
                'client_id' => null,
                'redirect_uris' => [
                    'https://lms.adin-ou.edu.ng/integrations/oidc/callback',
                ],
                'post_logout_redirect_uris' => [],
            ],
            'elibrary' => [
                'issuer' => 'https://eportal.adin-ou.edu.ng',
                'client_id' => null,
                'redirect_uris' => [],
                'post_logout_redirect_uris' => [],
            ],
        ],
    ],
];
