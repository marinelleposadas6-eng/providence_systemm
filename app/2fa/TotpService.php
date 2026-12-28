<?php
declare(strict_types=1);

namespace App\TwoFactor;

use OTPHP\TOTP;

/**
 * TOTP generation and verification (RFC 6238) using the maintained spomky-labs/otphp library.
 */
final class TotpService
{
    public function __construct(
        private string $issuer,
        private int $period = 30,
        private int $digits = 6,
        private int $window = 1
    ) {
    }

    /** Generate a new cryptographically secure Base32 secret. */
    public function generateSecret(): string
    {
        $totp = TOTP::generate();
        $totp->setPeriod($this->period);
        $totp->setDigits($this->digits);
        return $totp->getSecret(); // Base32
    }

    /** Build a TOTP instance from an existing secret and account label. */
    public function make(string $secret, string $accountLabel): TOTP
    {
        $totp = TOTP::createFromSecret($secret);
        $totp->setPeriod($this->period);
        $totp->setDigits($this->digits);
        $totp->setLabel($accountLabel);
        $totp->setIssuer($this->issuer);
        return $totp;
    }

    /** Standard otpauth:// provisioning URI for QR/manual setup. */
    public function provisioningUri(string $secret, string $accountLabel): string
    {
        return $this->make($secret, $accountLabel)->getProvisioningUri();
    }

    /**
     * Verify a user-supplied code.
     * Returns the matched counter (time slice) on success, or null on failure.
     * $lastAcceptedCounter enables replay prevention (pass null to skip).
     */
    public function verify(string $secret, string $code, ?int $lastAcceptedCounter = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code ?? '');
        if ($code === null || !preg_match('/^\d{' . $this->digits . '}$/', $code)) {
            return null;
        }
        $totp = TOTP::createFromSecret($secret);
        $totp->setPeriod($this->period);
        $totp->setDigits($this->digits);

        $timestamp = time();
        $currentCounter = intdiv($timestamp, $this->period);

        // Check the window manually so we can enforce replay protection on the matched counter.
        for ($offset = -$this->window; $offset <= $this->window; $offset++) {
            $counter = $currentCounter + $offset;
            if ($lastAcceptedCounter !== null && $counter <= $lastAcceptedCounter) {
                continue; // already used / too old
            }
            $ts = $counter * $this->period;
            if (hash_equals($totp->at($ts), $code)) {
                return $counter;
            }
        }
        return null;
    }

    public function currentCounter(): int
    {
        return intdiv(time(), $this->period);
    }
}
