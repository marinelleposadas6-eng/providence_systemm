<?php
declare(strict_types=1);

namespace App\TwoFactor;

use RuntimeException;

final class EncryptionService
{
    private string $key;

    public function __construct(string $base64Key)
    {
        $key = base64_decode($base64Key, true);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException(
                '2FA encryption key is missing or invalid. Provide a base64-encoded 32-byte key via TFA_ENCRYPTION_KEY.'
            );
        }
        $this->key = $key;
    }

    public static function generateKey(): string
    {
        return base64_encode(random_bytes(32));
    }

    /**
     * Encrypt a plaintext secret with AES-256-GCM (authenticated encryption).
     * Returns a base64 blob containing version + iv + tag + ciphertext.
     */
    public function encrypt(string $plaintext): string
    {
        $iv = random_bytes(12); // recommended nonce size for GCM
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );
        if ($ciphertext === false) {
            throw new RuntimeException('Failed to encrypt 2FA secret.');
        }
        // version(1) + iv(12) + tag(16) + ciphertext
        return base64_encode("\x01" . $iv . $tag . $ciphertext);
    }

    public function decrypt(string $encoded): string
    {
        $blob = base64_decode($encoded, true);
        if ($blob === false || strlen($blob) < (1 + 12 + 16 + 1)) {
            throw new RuntimeException('Stored 2FA secret is corrupt.');
        }
        $version = $blob[0];
        if ($version !== "\x01") {
            throw new RuntimeException('Unsupported 2FA secret format.');
        }
        $iv = substr($blob, 1, 12);
        $tag = substr($blob, 13, 16);
        $ciphertext = substr($blob, 29);

        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        if ($plaintext === false) {
            throw new RuntimeException('Failed to decrypt 2FA secret (key mismatch or data tampered).');
        }
        return $plaintext;
    }
}
