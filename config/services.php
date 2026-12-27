<?php

return [

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'key' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // The headless browser behind the crawler, the console checks and the visual diffs.
    'browser' => [
        'node' => env('BROWSER_NODE_PATH'),
        'chrome' => env('BROWSER_CHROME_PATH'),
        // Chrome's sandbox can't start inside most containers, or as root.
        'no_sandbox' => (bool) env('BROWSER_NO_SANDBOX', false),
    ],

    // SSL Labs grades. An address registered with SSL Labs selects version 4 of their API.
    'ssllabs' => [
        'email' => env('SSLLABS_EMAIL'),
    ],

];
