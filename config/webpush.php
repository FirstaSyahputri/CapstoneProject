<?php

// US-13: kunci VAPID untuk web push. Buat dengan: php artisan webpush:keys
return [
    'public_key'  => env('VAPID_PUBLIC_KEY'),
    'private_key' => env('VAPID_PRIVATE_KEY'),   // PEM yang di-base64 (satu baris)
    'subject'     => env('VAPID_SUBJECT', 'mailto:admin@jobskuy.test'),
];
