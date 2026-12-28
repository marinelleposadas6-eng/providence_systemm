<?php
declare(strict_types=1);

use App\TwoFactor\AuthController;
use App\TwoFactor\TwoFactorService;

$autoload = __DIR__ . '/../../vendor/autoload.php';
if (!file_exists($autoload)) {
    throw new RuntimeException(
        '2FA dependencies are not installed. Run "composer install" in the project root.'
    );
}
require_once $autoload;
require_once __DIR__ . '/../../config/database.php';

function tfa_service(): TwoFactorService
{
    static $svc = null;
    if ($svc instanceof TwoFactorService) {
        return $svc;
    }
    $config = require __DIR__ . '/../../config/2fa.php';
    $svc = new TwoFactorService(tfa_pdo(), $config);
    return $svc;
}

function tfa_configured(): bool
{
    $config = require __DIR__ . '/../../config/2fa.php';
    $key = (string)($config['encryption_key'] ?? '');
    if ($key === '') {
        return false;
    }
    $raw = base64_decode($key, true);
    return $raw !== false && strlen($raw) === 32;
}

/** Called after primary credentials pass. Returns a redirect to the OTP screen, or null. */
function tfa_begin_login(array $user, string $userType, string $redirectAfter): ?string
{
    return (new AuthController(tfa_service()))->beginLoginChallenge($user, $userType, $redirectAfter);
}

/** Resolve the signed-in account for 2FA self-service pages, or null if unauthenticated. */
function tfa_current_identity(): ?array
{
    $username = trim((string)($_SESSION['username'] ?? $_SESSION['program_officer'] ?? $_SESSION['parish_user'] ?? ''));
    if ($username === '') {
        return null;
    }
    $type = (string)($_SESSION['user_type'] ?? '');
    if ($type === 'parish') {
        $userType = 'parish';
    } elseif ($type === 'program_officer' || isset($_SESSION['program_officer'])) {
        $userType = 'program_officer';
    } else {
        return null;
    }

    $svc = tfa_service();
    [$table, $idCol] = $svc->tableFor($userType);
    $stmt = tfa_pdo()->prepare("SELECT * FROM {$table} WHERE username = :u LIMIT 1");
    $stmt->execute([':u' => $username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    return [
        'user_type' => $userType,
        'user_id' => (int)$row[$idCol],
        'username' => (string)$row['username'],
        'password_hash' => (string)$row['password'],
    ];
}

function tfa_verify_password(string $password, array $identity): bool
{
    return password_verify($password, $identity['password_hash']);
}

/** Session key holding the timestamp of the last export TOTP verification. */
const TFA_EXPORT_GRANT_KEY = '2fa_export_ok';

/** Flag the session as export-verified (called after a successful OTP check). */
function tfa_grant_export(): void
{
    $_SESSION[TFA_EXPORT_GRANT_KEY] = time();
}

/** True while a recent export verification is inside the configured grant window. */
function tfa_export_granted(): bool
{
    $granted = $_SESSION[TFA_EXPORT_GRANT_KEY] ?? 0;
    if (!is_numeric($granted)) {
        return false;
    }
    $config = require __DIR__ . '/../../config/2fa.php';
    $window = (int)($config['export_grant_seconds'] ?? 300);
    return (time() - (int)$granted) <= $window;
}

/**
 * Guard for data-export endpoints (Excel/PDF). Accounts with 2FA enabled must
 * have verified an OTP within the grant window (see auth/2fa_export_verify.php);
 * accounts without 2FA pass through untouched.
 */
function tfa_require_export(): void
{
    $identity = tfa_current_identity();
    if ($identity === null) {
        return; // The page's own auth check handles unauthenticated requests.
    }
    $svc = tfa_service();
    if (!$svc->isEnabled($identity['user_type'], (int)$identity['user_id'])) {
        return;
    }
    if (tfa_export_granted()) {
        return;
    }
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Export blocked: this account uses two-factor authentication. Go back to the page and use the Export button to verify your authenticator code first.');
}
