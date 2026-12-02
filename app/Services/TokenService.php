<?php

namespace App\Services;

use RuntimeException;

class TokenService
{
    public function newToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public function fingerprint(string $token): string
    {
        $configured = config('qr-security.token_hmac_key');
        $key = is_string($configured) ? base64_decode($configured, true) : false;

        if ($key === false || strlen($key) < 32) {
            throw new RuntimeException('QR_TOKEN_HMAC_KEY doit contenir au moins 32 octets encodés en base64.');
        }

        return hash_hmac('sha256', $token, $key);
    }
}
