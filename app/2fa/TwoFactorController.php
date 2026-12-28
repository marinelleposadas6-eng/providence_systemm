<?php
declare(strict_types=1);

namespace App\TwoFactor;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

final class TwoFactorController
{
    public function __construct(private TwoFactorService $twoFactor)
    {
    }

    public function status(string $userType, int $userId): array
    {
        $enabled = $this->twoFactor->isEnabled($userType, $userId);
        $remaining = $enabled ? $this->twoFactor->remainingRecoveryCodes($userType, $userId) : 0;
        return ['enabled' => $enabled, 'remaining_recovery_codes' => $remaining];
    }

    /** Begin setup: returns secret + QR data URI. */
    public function beginSetup(string $userType, int $userId, string $accountLabel): array
    {
        $data = $this->twoFactor->beginSetup($userType, $userId, $accountLabel);
        $qr = $this->qrDataUri($data['uri']);
        return [
            'secret' => $data['secret'],
            'uri' => $data['uri'],
            'qr_data_uri' => $qr,
        ];
    }

    /** Confirm setup with OTP. On success returns recovery codes (show once). */
    public function confirmSetup(string $userType, int $userId, string $code): array
    {
        return $this->twoFactor->confirmSetup($userType, $userId, $code);
    }

    /** Disable 2FA (requires password verified by caller + OTP). */
    public function disable(string $userType, int $userId, string $code): array
    {
        return $this->twoFactor->disable($userType, $userId, $code);
    }

    /** Regenerate recovery codes (requires password + OTP). */
    public function regenerateRecoveryCodes(string $userType, int $userId, string $code): array
    {
        return $this->twoFactor->regenerateRecoveryCodes($userType, $userId, $code);
    }

    /** Render a QR code as a PNG data URI (no external service, no secret leakage). */
    public function qrDataUri(string $otpauthUri): string
    {
        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel' => QRCode::ECC_M,
            'scale' => 5,
            'imageBase64' => true,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);
        return (new QRCode($options))->render($otpauthUri);
    }
}
