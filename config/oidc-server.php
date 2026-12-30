<?php

declare(strict_types=1);
use Admin9\OidcServer\Models\OidcClient;
use App\Models\User;

return [
    'issuer' => env('OIDC_ISSUER', env('APP_URL')),

    'user_model' => User::class,

    'configure_passport' => true,

    'ignore_passport_routes' => true,

    'authorization_view' => 'oidc-server::authorize',

    'freshness' => [
        'redis_connection' => env('OIDC_FRESHNESS_REDIS_CONNECTION', 'default'),
    ],

    'client_model' => OidcClient::class,

    'scopes' => [
        'openid' => [
            'description' => 'OpenID Connect authentication',
            'claims' => ['sub'],
        ],
    ],

    'default_scopes' => ['openid'],

    'claims_resolver' => [],

    'default_claims_map' => [],

    'tokens' => [
        'access_token_ttl' => (int) env('OIDC_ACCESS_TOKEN_TTL', 900),
        'refresh_token_ttl' => (int) env('OIDC_REFRESH_TOKEN_TTL', 604800),
        'id_token_ttl' => (int) env('OIDC_ID_TOKEN_TTL', 900),
    ],

    'response_types_supported' => [
        'code',
    ],

    'grant_types_supported' => [
        'authorization_code',
        'refresh_token',
        'client_credentials',
    ],

    'token_endpoint_auth_methods_supported' => [
        'client_secret_basic',
        'client_secret_post',
    ],

    'id_token_signing_alg_values_supported' => [
        'RS256',
    ],

    'subject_types_supported' => [
        'public',
    ],

    'code_challenge_methods_supported' => [
        'S256',
    ],

    'post_logout_redirect_uris_supported' => [],

    'post_logout_redirect_uris' => [],

    'introspection_allowed_clients' => [],

    'routes' => [
        'enabled' => true,
        'discovery_middleware' => [],
        'authorization_middleware' => [],
        'token_middleware' => [],
        'userinfo_middleware' => ['auth:api'],
    ],
];
