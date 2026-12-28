<?php
declare(strict_types=1);

/**
 * 2FA configuration.
 *
 * The encryption key MUST be 32 random bytes, base64-encoded, and kept OUTSIDE
 * the database. Set it via TFA_ENCRYPTION_KEY or the gitignored config/2fa_key.php
 * returning the key string. Generate one with:
 *   php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
 */
$key = (string)(getenv('TFA_ENCRYPTION_KEY') ?: '');
if ($key === '' && is_file(__DIR__ . '/2fa_key.php')) {
    $key = (string)(require __DIR__ . '/2fa_key.php');
}
return [
    'issuer' => getenv('TFA_ISSUER') ?: 'Providence Scholarship System',
    'digits' => 6,
    'period' => 30,
    'window' => 1, // accept codes from +/- 1 time step (clock drift)
    'recovery_code_count' => 10,
    'recovery_code_length' => 8, // chars per group; codes shown as XXXX-XXXX
    'max_attempts' => 5,
    'lockout_minutes' => 15,
    // Seconds a verified session stays unlocked for protected exports (Excel/PDF).
    'export_grant_seconds' => 300,
    // Base64-encoded 32-byte key. REQUIRED in production.
    'encryption_key' => $key,
];
