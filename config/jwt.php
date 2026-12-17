<?php

return [
    'secret' => env('JWT_SECRET') ?: env('APP_KEY'),
    'issuer' => env('JWT_ISSUER', env('APP_URL', 'office-equipment-catalog')),
    'audience' => env('JWT_AUDIENCE', 'office-equipment-catalog'),
    'algorithm' => 'HS256',
    'leeway' => 0,
    'access_ttl' => 15,
    'refresh_ttl' => 7 * 24 * 60,
    'cookies' => [
        'access_name' => 'catalog_access_token',
        'refresh_name' => 'catalog_refresh_token',
        'same_site' => 'lax',
        'secure' => env('JWT_COOKIE_SECURE'),
    ],
];
