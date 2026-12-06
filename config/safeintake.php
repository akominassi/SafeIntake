<?php

return [

    /*
    | Where the "Quick exit" button and the Escape key send the visitor.
    | Pick a common, harmless site for your context.
    */
    'quick_exit_url' => env('QUICK_EXIT_URL', 'https://www.google.com/'),

    /*
    | Largest attachment accepted, in bytes (before encryption).
    | Make sure PHP's post_max_size / upload limits allow ~1.4x this value,
    | because the ciphertext is sent base64-encoded.
    */
    'max_attachment_bytes' => (int) env('MAX_ATTACHMENT_BYTES', 5 * 1024 * 1024),

    /*
    | Largest encrypted payload (the text fields), in base64 characters.
    */
    'max_payload_chars' => 400000,

    'locales' => ['fr', 'en'],

    /*
    | The single administrator, created with `php artisan safeintake:admin`.
    | ADMIN_PASSWORD is only read by that command: remove it from .env
    | once the account exists. Only the Argon2id hash is stored.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
