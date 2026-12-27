<?php

return [

    // The user agent every checker introduces itself with.
    'user_agent' => env('USER_AGENT', 'Mozilla/5.0+(compatible; Googlebot/2.1; +http://www.google.com/bot.html; +Odin)'),

    // How many days of uptime to report on? This effects DB performance.
    'max_uptime_age' => (int) env('MAX_UPTIME_AGE', 90),

    // Browser console messages that contain one of these phrases are not reported.
    'ignore_console_errors' => [
        //
    ],

    // Redirect every request to the address in APP_URL.
    'enforce_domain' => (bool) env('ENFORCE_DOMAIN', false),

    'name' => env('APP_NAME', 'Laravel'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'asset_url' => env('ASSET_URL'),
    'timezone' => env('TIME_ZONE', 'Europe/London'),

    'locale' => 'en',
    'fallback_locale' => 'en',
    'faker_locale' => 'en_US',

    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => [
        ...array_filter(explode(',', (string) env('APP_PREVIOUS_KEYS', ''))),
    ],

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'file'),
    ],

];
