<?php

// Settings that differ between your machine and the live site come from environment variables.
// Locally they can go in a .env file, which stays out of Git. See .env.example.

return [
    'name' => json_decode(file_get_contents(__DIR__ . '/igniter.json'), true)['name'],

    // The app's public address, used for links in emails. Never taken from the request, which can be faked.
    'url' => rtrim(getenv('APP_URL') ?: 'http://localhost:8000', '/'),

    // Off unless asked for, so a deployed app never leaks stack traces.
    // `php ignite serve` turns it on for local development.
    'debug' => filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOL),

    // How long a visitor stays recognised, which includes staying logged in.
    'session_days' => 14,

    // Only for apps behind a proxy or load balancer: its addresses, separated by commas.
    'trusted_proxies' => array_filter(array_map('trim', explode(',', getenv('TRUSTED_PROXIES') ?: ''))),

    'database' => [
        'driver' => 'sqlite',
        'database' => getenv('DB_PATH') ?: __DIR__ . '/storage/app.sqlite',
        'foreign_key_constraints' => true,
        // Lets people read while someone else is saving, and waits up to 5 seconds instead of failing when busy.
        'journal_mode' => 'WAL',
        'synchronous' => 'NORMAL',
        'busy_timeout' => 5000,
    ],
];
