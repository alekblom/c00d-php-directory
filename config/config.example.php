<?php
// SPDX-License-Identifier: MIT
// Copy to config/config.php and adjust.

return [
    // Admin login password. Leave empty to auto-generate one into
    // data/.generated_password on first run.
    'password' => '',

    // SQLite needs no setup at all — that is the default.
    // For MySQL, switch the driver and fill in credentials. The schema is
    // identical on both, so you can move between them later without
    // changing anything else in the app.
    'db' => [
        'driver' => 'sqlite',                              // 'sqlite' | 'mysql'
        'path'   => dirname(__DIR__) . '/data/directory.sqlite',
        // 'host' => 'localhost',
        // 'port' => 3306,
        // 'name' => 'directory',
        // 'user' => '',
        // 'pass' => '',
    ],

    // Read-only demo: anyone with the admin password can browse every screen,
    // but no write is accepted. Only settable here, so a visitor cannot turn it
    // off from inside the admin.
    'demo_mode' => false,

    'timezone' => 'UTC',
    'debug'    => false,

    'site' => [
        'name'    => 'c00d Directory',       // shown in the header + <title>
        'tagline' => 'A hand-curated directory of great sites.',
    ],

    'directory' => [
        'per_category'       => 10,    // listings inside each homepage category box
        'per_page'           => 30,    // listings per page (category / search)
        'allow_submissions'  => true,  // public "Submit a listing" form
        'min_submit_seconds' => 3,     // submissions faster than this are treated as bots
        'max_submit_per_hour' => 5,    // per IP
        'max_description'    => 2000,  // max chars in a listing description
        'show_ratings'       => true,  // rating column on listing rows

        // JSON API at /api/v1 — for a headless front end, a mobile app, or a
        // static-site generator that fetches at build time. Off by default;
        // switch it on here or in the admin settings screen.
        'api_enabled'        => false,
        'api_cors_origins'   => '*',   // comma-separated origins, or * for any
    ],

    // Favicons are fetched once per listing and cached in public/favicons/.
    'favicons' => [
        'enabled' => true,
        'timeout' => 8,
    ],
];
