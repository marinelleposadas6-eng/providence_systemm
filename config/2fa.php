<?php
declare(strict_types=1);

/**
 * 2FA configuration.
 *
 * The encryption key MUST be 32 random bytes, base64-encoded, and kept OUTSIDE
 * the database. Set it via the environment (TFA_ENCRYPTION_KEY) or in this
 * file (do not commit a real key). Generate one with:
 *   php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
 */
return [
    'issuer' => getenv('TFA_ISSUER') ?: 'Providence Scholarship System',
    'digits' => 6,
    'period' => 30,
    'window' => 1, // accept codes from +/- 1 time step (clock drift)
    'recovery_code_count' => 10,
    'recovery_code_length' => 8, // chars per group; codes shown as XXXX-XXXX
    'max_attempts' => 5,
    'lockout_minutes' => 15,
    // Base64-encoded 32-byte key. REQUIRED in production.
    'encryption_key' => getenv('TFA_ENCRYPTION_KEY') ?: '',
];
