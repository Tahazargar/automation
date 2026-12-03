<?php

declare(strict_types=1);

return [
    'version' => env('API_VERSION', 'v1'),

    /*
    |--------------------------------------------------------------------------
    | Rate limiting
    |--------------------------------------------------------------------------
    |
    | Requests per minute for the general API limiter and for the stricter
    | authentication limiter (login/register are the classic brute-force
    | targets).
    |
    */
    'rate_limit' => (int) env('API_RATE_LIMIT', 60),
    'auth_rate_limit' => (int) env('API_AUTH_RATE_LIMIT', 5),
];
