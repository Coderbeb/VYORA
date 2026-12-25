<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Web Push (VAPID) Configuration
    |--------------------------------------------------------------------------
    |
    | Generate keys once with: php artisan webpush:vapid
    | Add VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, and VAPID_SUBJECT to your .env
    |
    */
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:support@vyora.com'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Dispatch Strategy
    |--------------------------------------------------------------------------
    |
    | "terminating" (default): sends Web Push right after the HTTP response
    | is returned to the guest, requiring no long-running queue worker daemon
    | (ideal for MilesWeb / shared Apache hosting).
    |
    | "sync": sends immediately inline (useful in tests or CLI scripts).
    | "queue": dispatches a queued job (requires php artisan queue:work).
    |
    */
    'dispatch' => env('WEBPUSH_DISPATCH', 'terminating'),

    /*
    |--------------------------------------------------------------------------
    | Default Notification TTL (seconds)
    |--------------------------------------------------------------------------
    |
    | Keep undelivered order alerts alive for up to 1 hour if a device is
    | temporarily offline, while avoiding stale notifications hours later.
    |
    */
    'ttl' => (int) env('WEBPUSH_TTL', 3600),
];
