<?php

namespace App\Services;

use RuntimeException;

class SodiumEncryptionService
{
    public function encryptEtu(string $value): string
    {
        return $this->encrypt($value, 'qr-security.etu_encryption_key');
    }

    public function decryptEtu(string $value): string
    {
        return $this->decrypt($value, 'qr-security.etu_encryption_key');
    }

    public function encryptToken(string $value): string
    {
        return $this->encrypt($value, 'qr-security.token_encryption_key');
    }

    public function decryptToken(string $value): string
    {
        return $this->decrypt($value, 'qr-security.token_encryption_key');
    }

    private function encrypt(string $value, string $configKey): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($value, $nonce, $this->key($configKey));

        return base64_encode($nonce.$ciphertext);
    }

    private function decrypt(string $value, string $configKey): string
    {
        $decoded = base64_decode($value, true);
        if ($decoded === false || strlen($decoded) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Donnée chiffrée invalide.');
        }

        $nonce = substr($decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plaintext = sodium_crypto_secretbox_open(
            substr($decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            $nonce,
            $this->key($configKey),
        );

        if ($plaintext === false) {
            throw new RuntimeException('Impossible de déchiffrer la donnée. Vérifiez la clé de chiffrement.');
        }

        return $plaintext;
    }

    private function key(string $configKey): string
    {
        $configured = config($configKey);
        $key = is_string($configured) ? base64_decode($configured, true) : false;

        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException("La clé {$configKey} doit être une clé base64 de 32 octets.");
        }

        return $key;
    }
}
