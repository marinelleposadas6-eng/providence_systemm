<?php
declare(strict_types=1);

namespace App\TwoFactor;

use PDO;

final class AuthController
{
    public function __construct(private TwoFactorService $twoFactor)
    {
    }

    /**
     * Called after primary credentials (username+password) are validated.
     * If 2FA is enabled, stages a pending challenge in the session and returns the redirect URL.
     * If not enabled, returns null (caller should complete login normally).
     */
    public function beginLoginChallenge(array $user, string $userType, string $redirectAfter): ?string
    {
        $userId = (int)$user['id'];
        if (!$this->twoFactor->isEnabled($userType, $userId)) {
            return null;
        }
        // Stage pending 2FA — do NOT mark the user as fully authenticated yet.
        $_SESSION['2fa_pending'] = [
            'user_type' => $userType,
            'user_id' => $userId,
            'username' => (string)($user['username'] ?? ''),
            'redirect' => $redirectAfter,
            'started_at' => time(),
            'remember' => [
                // Minimal data needed to finalize the session after OTP success.
                'full_name' => (string)($user['full_name'] ?? ''),
                'parish_name' => (string)($user['parish_name'] ?? ''),
                'user_role' => (string)($user['role'] ?? 'officer'),
                'brand_id' => $user['brand_id'] ?? null,
            ],
        ];
        return '../auth/2fa_verify.php';
    }

    /** Complete the login after successful OTP/recovery verification. */
    public function finalizeLogin(array $pending): void
    {
        session_regenerate_id(true);
        $type = $pending['user_type'];
        $remember = $pending['remember'] ?? [];
        $username = (string)($pending['username'] ?? '');

        $_SESSION = ['_last_regenerated' => time()];
        $_SESSION['username'] = $username;
        $_SESSION['user_id'] = (int)$pending['user_id'];
        $_SESSION['user_type'] = $type;
        $_SESSION['full_name'] = (string)($remember['full_name'] ?? '');

        if ($type === 'program_officer') {
            $_SESSION['program_officer'] = $username;
            $_SESSION['user_role'] = (string)($remember['user_role'] ?? 'officer');
            $brandId = $remember['brand_id'] ?? null;
            if ($_SESSION['user_role'] === 'officer' && !empty($brandId) && function_exists('setCurrentBrandId')) {
                setCurrentBrandId((int)$brandId);
            }
        } elseif ($type === 'parish') {
            $_SESSION['parish_user'] = $username;
            $_SESSION['parish_name'] = (string)($remember['parish_name'] ?? '');
            if ($_SESSION['full_name'] === '' && $_SESSION['parish_name'] !== '') {
                $_SESSION['full_name'] = $_SESSION['parish_name'];
            }
        }

        unset($_SESSION['2fa_pending']);
    }

    public static function pending(): ?array
    {
        $p = $_SESSION['2fa_pending'] ?? null;
        if (!is_array($p) || empty($p['user_id']) || empty($p['user_type'])) {
            return null;
        }
        // Expire pending challenge after 10 minutes.
        if ((time() - (int)($p['started_at'] ?? 0)) > 600) {
            unset($_SESSION['2fa_pending']);
            return null;
        }
        return $p;
    }

    public static function clearPending(): void
    {
        unset($_SESSION['2fa_pending']);
    }
}
