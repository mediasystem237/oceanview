<?php

return [

    /*
    | Extranet: signed-in users are logged out after this many minutes without
    | any request, even with "remember me" (shared front-desk computer).
    */
    'idle_timeout_minutes' => (int) env('SECURITY_IDLE_MINUTES', 60),

    /* Login journal entries older than this are pruned by the scheduler. */
    'login_events_retention_days' => (int) env('SECURITY_LOGIN_RETENTION_DAYS', 180),

    /*
    | Content-Security-Policy, sent in production only (the Vite dev server
    | serves scripts from another origin). Alpine.js evaluates its expressions,
    | hence 'unsafe-eval'; inline on* handlers are not used anywhere.
    */
    'csp' => [
        'enabled' => (bool) env('SECURITY_CSP', env('APP_ENV') === 'production'),
        'report_only' => (bool) env('SECURITY_CSP_REPORT_ONLY', false),
        'directives' => [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'unsafe-eval'"],
            'style-src' => ["'self'", "'unsafe-inline'", 'https://fonts.bunny.net'],
            'font-src' => ["'self'", 'https://fonts.bunny.net', 'data:'],
            'img-src' => ["'self'", 'data:', 'blob:'],
            'connect-src' => ["'self'"],
            'frame-src' => ['https://www.google.com', 'https://maps.google.com'],
            'frame-ancestors' => ["'self'"],
            'form-action' => ["'self'"],
            'base-uri' => ["'self'"],
            'object-src' => ["'none'"],
        ],
    ],
];
