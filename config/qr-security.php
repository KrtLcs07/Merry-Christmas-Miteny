<?php

return [
    'token_hmac_key' => env('QR_TOKEN_HMAC_KEY'),
    'token_encryption_key' => env('QR_TOKEN_ENCRYPTION_KEY'),
    'etu_encryption_key' => env('QR_ETU_ENCRYPTION_KEY'),
    'preview_minutes' => (int) env('QR_PREVIEW_MINUTES', 20),
    'revelation_minutes' => (int) env('QR_REVELATION_MINUTES', 10),
    'generation_limit' => (int) env('QR_GENERATION_LIMIT', 250),
];
