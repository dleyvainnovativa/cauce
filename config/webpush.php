<?php

// VAPID keys for Web Push (spec §5.9). Generate with: php artisan cauce:vapid
return [
    'subject' => env('VAPID_SUBJECT', 'mailto:admin@example.mx'),
    'public_key' => env('VAPID_PUBLIC_KEY'),
    'private_key' => env('VAPID_PRIVATE_KEY'),
];
