<?php

/**
 * CORS Configuration — untuk komunikasi Vercel (frontend) ↔ Railway (backend API).
 *
 * catat: karena API ini menggunakan Sanctum Personal Access Token (Bearer Token)
 * dan BUKAN session cookie, supports_credentials tetap false.
 * Ini mengizinkan cross-origin request TANPA credentials.
 *
 * Environment variables yang perlu diset:
 *   FRONTEND_URL=http://localhost:5173        (development)
 *   FRONTEND_URL=https://your-app.vercel.app (production, Vercel domain)
 */

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        env('FRONTEND_URL', 'http://localhost:5173'),
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
