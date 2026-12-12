<?php

/*
|--------------------------------------------------------------------------
| Event demo
|--------------------------------------------------------------------------
|
| The private farm dashboard (/farm), client portal (/client) and the public
| QR batch page (/batch/{code}). Everything here defaults to off: a missing or
| misspelt variable hides the demo, it never opens it up.
|
*/

return [

    // Master switch for /farm and /client. Off means 404, not 403.
    'enabled' => (bool) env('DEMO_ENABLED', false),

    // Optional. Any date Carbon can parse, read in the timezone below.
    'expires_at' => env('DEMO_EXPIRES_AT'),

    // The one shared login. Leaving either empty keeps the demo at 404.
    'username' => env('DEMO_USERNAME'),
    'password' => env('DEMO_PASSWORD'),

    // Separate switch, so printed QR codes can outlive the dashboards.
    'public_batch_enabled' => (bool) env('DEMO_PUBLIC_BATCH', false),

    // What QR codes encode. Never derived from the request host: a code printed
    // from a preview address would point at the preview for ever.
    'public_url' => rtrim((string) (env('DEMO_PUBLIC_URL') ?: 'https://rootz.om'), '/'),

    // Timestamps are stored in UTC; days are counted on this calendar.
    'timezone' => env('DEMO_TIMEZONE') ?: 'Asia/Muscat',

    'cycle_days' => 45,

    // Batches whose QR code is printed. Read-only, because anyone holding the
    // shared login could otherwise change what people see when they scan it.
    'locked_batches' => ['RZ-26-0142'],

];
