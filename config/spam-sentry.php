<?php

return [
    'abuseip' => [
        'key' => env('ABUSEIPDB_API_KEY'),
        'cache_days' => (int) env('SPAM_SENTRY_ABUSEIP_CACHE_DAYS', 28),
    ],
];
