<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Credentialed (cookie-based) CORS requests cannot use a wildcard origin, so the SPA's
    // own origin is listed explicitly via env rather than '*'.
    'allowed_origins' => explode(',', env('FRONTEND_URL', 'http://localhost:5173')),

    // Every tenant subdomain of the central domain shares the SPA's origin pattern —
    // listing each org individually in allowed_origins isn't workable as tenants are
    // created at runtime. No-op (empty) when CENTRAL_DOMAIN isn't set.
    'allowed_origins_patterns' => array_filter([
        env('CENTRAL_DOMAIN') ? '#^https?://[a-z0-9-]+\.'.preg_quote(env('CENTRAL_DOMAIN'), '#').'(:\d+)?$#' : null,
    ]),

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
