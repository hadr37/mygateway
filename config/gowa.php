<?php

return [
    // Internal address of the GOWA engine (mygateway/gowa). Only Laravel talks to it.
    'base_url' => rtrim(env('GOWA_URL', 'http://127.0.0.1:3100'), '/'),
    'username' => env('GOWA_USERNAME', 'gateway'),
    'password' => env('GOWA_PASSWORD', ''),
    'timeout' => (int) env('GOWA_TIMEOUT', 60),

    // Address GOWA uses to deliver webhooks back to this app.
    'callback_url' => rtrim(env('GOWA_CALLBACK_URL', env('APP_URL', 'http://127.0.0.1:8000')), '/'),

    // Events GOWA forwards for every device.
    'webhook_events' => 'message,message.ack,device.logged_out,device.temporary_ban',

    // Defaults for the Fonnte-style API.
    'default_country_code' => env('GATEWAY_COUNTRY_CODE', '62'),

    // Package given to new registrations (matched by name).
    'default_package' => env('GATEWAY_DEFAULT_PACKAGE', 'Free'),

    // Allow user webhooks and media URLs on private/loopback addresses (dev only).
    'allow_private_urls' => (bool) env('GATEWAY_ALLOW_PRIVATE_URLS', false),
];
