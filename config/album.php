<?php

return [
    'r2' => [
        'account' => env('R2_ACCOUNT_ID'),
        'key' => env('R2_ACCESS_KEY_ID'),
        'secret' => env('R2_SECRET_ACCESS_KEY'),
        'bucket' => env('R2_BUCKET'),
    ],
    'max_original_bytes' => 50 * 1024 * 1024,
    'max_variant_bytes' => 8 * 1024 * 1024,
    'trash_days' => 30,
    'guest_link_minutes' => 60,
    'default_quota_gb' => 50,
    'invite_expiry_days' => 7,
];
