<?php
declare(strict_types=1);

/**
 * Integration tests for the 2FA module. Run from the project root:
 *   php tests/two_factor_test.php
 * Requires the MySQL schema from migrations/002_two_factor_auth.sql and a
 * configured 2FA encryption key (TFA_ENCRYPTION_KEY or config/2fa_key.php).
 * Creates and removes its own temporary user; does not touch real accounts.
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../app/2fa/bootstrap.php';

use App\TwoFactor\AuthController;
use App\TwoFactor\EncryptionService;
use App\TwoFactor\TotpService;
use App\TwoFactor\TwoFactorService;

$pass = 0;
$fail = 0;

function check(bool $condition, string $label): void
{
    global $pass, $fail;
    if ($condition) {
        $pass++;
        echo "  PASS  {$label}\n";
    } else {
        $fail++;
        echo "  FAIL  {$label}\n";
    }
}

function otpFor(TotpService $totp, string $secret, int $offset = 0): string
{
    $otp = $totp->make($secret, 'test');
    return $otp->at(($totp->currentCounter() + $offset) * $otp->getPeriod());
}

function wrongOtp(string $valid): string
{
    return str_pad((string)(((int)$valid + 1) % 1000000), 6, '0', STR_PAD_LEFT);
}

$pdo = tfa_pdo();
$svc = tfa_service();
$username = '__tfa_test_' . bin2hex(random_bytes(4)) . '__';

try {
    echo "1. EncryptionService\n";
    $crypto = new EncryptionService((string)$svc->config()['encryption_key']);
    $blob = $crypto->encrypt('JBSWY3DPEHPK3PXP');
    check($blob !== 'JBSWY3DPEHPK3PXP' && $crypto->decrypt($blob) === 'JBSWY3DPEHPK3PXP', 'AES-256-GCM roundtrip');
    $tampered = $blob;
    $tampered[10] = $tampered[10] === 'A' ? 'B' : 'A';
    $rejected = false;
    try {
        @$crypto->decrypt($tampered);
    } catch (Throwable) {
        $rejected = true;
    }
    check($rejected, 'tampered ciphertext rejected');

    echo "2. TotpService (RFC 6238)\n";
    $totp = $svc->totp();
    $secret = $totp->generateSecret();
    check(preg_match('/^[A-Z2-7]{16,}$/', $secret) === 1, 'Base32 secret generated');
    $rfcTotp = \OTPHP\TOTP::createFromSecret('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', new \OTPHP\InternalClock());
    $rfcTotp->setDigits(6);
    $rfcTotp->setPeriod(30);
    $rfcTotp->setDigest('sha1');
    check($rfcTotp->at(59) === '287082', 'RFC 6238 test vector (T=59, 6 digits)');
    $now = otpFor($totp, $secret);
    check($totp->verify($secret, $now, null) === $totp->currentCounter(), 'valid current OTP accepted');
    check($totp->verify($secret, wrongOtp($now), null) === null, 'invalid OTP rejected');
    $expired = otpFor($totp, $secret, -5);
    check($totp->verify($secret, $expired, null) === null, 'expired OTP rejected');
    check($totp->verify($secret, $now, $totp->currentCounter()) === null, 'replayed counter rejected');
    check($totp->verify($secret, $now, $totp->currentCounter() - 1) === $totp->currentCounter(), 'previous counter accepted with window');

    echo "3. Setup and activation\n";
    $stmt = $pdo->prepare('INSERT INTO program_officers (username, password, full_name) VALUES (:u, :p, :n)');
    $stmt->execute([
        ':u' => $username,
        ':p' => password_hash('test-password', PASSWORD_DEFAULT),
        ':n' => 'TFA Test User',
    ]);
    $row = $svc->fetchUserRow('program_officer', (int)$pdo->lastInsertId());
    $uid = (int)$row['id'];

    $setup = $svc->beginSetup('program_officer', $uid, $username);
    $row = $svc->fetchUserRow('program_officer', $uid);
    check((int)$row['two_factor_enabled'] === 0, '2FA stays disabled during setup');
    check(strpos((string)$row['two_factor_secret'], $setup['secret']) === false, 'secret stored encrypted, not plaintext');
    check(strpos($setup['uri'], 'otpauth://totp/') === 0, 'otpauth provisioning URI generated');
    check($crypto->decrypt((string)$row['two_factor_secret']) === $setup['secret'], 'stored secret decrypts correctly');

    $bad = $svc->confirmSetup('program_officer', $uid, wrongOtp(otpFor($totp, $setup['secret'])));
    check(!$bad['ok'] && !$svc->isEnabled('program_officer', $uid), 'invalid OTP does not activate 2FA');

    $confirmOtp = otpFor($totp, $setup['secret']);
    $good = $svc->confirmSetup('program_officer', $uid, $confirmOtp);
    check($good['ok'] && $svc->isEnabled('program_officer', $uid), 'valid OTP activates 2FA');
    $codes = (array)($good['recovery_codes'] ?? []);
    check(count($codes) === 10 && count(array_unique($codes)) === 10, '10 unique recovery codes generated');
    check($svc->remainingRecoveryCodes('program_officer', $uid) === 10, '10 hashed recovery codes stored');
    $hashes = $pdo->prepare('SELECT code_hash FROM two_factor_recovery_codes WHERE user_type = :t AND user_id = :id');
    $hashes->execute([':t' => 'program_officer', ':id' => $uid]);
    $allHashes = $hashes->fetchAll(PDO::FETCH_COLUMN);
    check(count($allHashes) === 10 && strpos(implode('|', $allHashes), $codes[0]) === false, 'recovery codes stored hashed only');
    $verified = 0;
    foreach ($codes as $c) {
        foreach ($allHashes as $h) {
            if (password_verify($c, (string)$h)) {
                $verified++;
                break;
            }
        }
    }
    check($verified === 10, 'all recovery codes verify against stored hashes');

    echo "4. Login OTP, replay and lockout\n";
    // Simulate the confirmation OTP belonging to the previous window so the current OTP is still usable.
    $reset = $pdo->prepare('UPDATE program_officers SET last_accepted_totp_counter = :c WHERE id = :id');
    $reset->execute([':c' => $totp->currentCounter() - 1, ':id' => $uid]);

    $failOtp = $svc->verifyLogin('program_officer', $uid, wrongOtp(otpFor($totp, $setup['secret'])));
    check(!$failOtp['ok'], 'invalid login OTP rejected');

    $loginOtp = otpFor($totp, $setup['secret']);
    $ok = $svc->verifyLogin('program_officer', $uid, $loginOtp);
    check($ok['ok'], 'valid login OTP accepted');

    $replay = $svc->verifyLogin('program_officer', $uid, $loginOtp);
    check(!$replay['ok'], 'replayed login OTP rejected');

    $svc->clearAttempts('program_officer', $uid);
    for ($i = 0; $i < (int)$svc->config()['max_attempts']; $i++) {
        $svc->verifyLogin('program_officer', $uid, '000000' === $loginOtp ? '111111' : '000000');
    }
    $locked = $svc->lockoutStatus('program_officer', $uid);
    check($locked['locked'], 'temporary lockout after max invalid attempts');
    $duringLock = $svc->verifyLogin('program_officer', $uid, $loginOtp);
    check(!$duringLock['ok'] && !empty($duringLock['lockout']), 'OTP rejected during lockout');
    $svc->clearAttempts('program_officer', $uid);

    echo "5. Recovery codes\n";
    check(!$svc->lockoutStatus('program_officer', $uid)['locked'], 'lockout cleared after attempts reset');
    check(!$svc->verifyRecoveryCode('program_officer', $uid, 'INVALID-CODE')['ok'], 'invalid recovery code rejected');
    check($svc->verifyRecoveryCode('program_officer', $uid, $codes[0])['ok'], 'valid recovery code accepted');
    check(!$svc->verifyRecoveryCode('program_officer', $uid, $codes[0])['ok'], 'recovery code cannot be reused');
    check($svc->remainingRecoveryCodes('program_officer', $uid) === 9, 'recovery code count decremented');

    echo "6. Regeneration and disable\n";
    check(!$svc->regenerateRecoveryCodes('program_officer', $uid, wrongOtp($loginOtp))['ok'], 'invalid OTP blocks regeneration');
    $regen = $svc->regenerateRecoveryCodes('program_officer', $uid, $loginOtp);
    check($regen['ok'] && count((array)($regen['recovery_codes'] ?? [])) === 10, 'valid OTP regenerates codes');
    check(!$svc->verifyRecoveryCode('program_officer', $uid, $codes[1])['ok'], 'old recovery codes invalidated');
    $newCodes = (array)$regen['recovery_codes'];
    check($svc->verifyRecoveryCode('program_officer', $uid, $newCodes[0])['ok'], 'new recovery code works');

    check(!$svc->disable('program_officer', $uid, wrongOtp($loginOtp))['ok'], 'invalid OTP blocks disable');
    $disabled = $svc->disable('program_officer', $uid, $loginOtp);
    $after = $svc->fetchUserRow('program_officer', $uid);
    check($disabled['ok'] && (int)$after['two_factor_enabled'] === 0 && $after['two_factor_secret'] === null, 'valid OTP disables 2FA and clears secret');
    check($svc->remainingRecoveryCodes('program_officer', $uid) === 0, 'recovery codes deleted on disable');
    $log = $pdo->prepare("SELECT COUNT(*) FROM activity_log WHERE actor = :u AND action = '2fa_disabled'");
    $log->execute([':u' => $username]);
    check((int)$log->fetchColumn() >= 1, 'disable security event logged');

    echo "7. Login challenge staging\n";
    $svc->beginSetup('program_officer', $uid, $username);
    $svc->confirmSetup('program_officer', $uid, otpFor($totp, $crypto->decrypt((string)$svc->fetchUserRow('program_officer', $uid)['two_factor_secret'])));
    $_SESSION = [];
    $challenge = (new AuthController($svc))->beginLoginChallenge($after, 'program_officer', '../dashboard.php');
    check($challenge === '2fa_verify.php' && AuthController::pending() !== null, 'pending OTP challenge staged');
    (new AuthController($svc))->finalizeLogin(AuthController::pending());
    check(($_SESSION['program_officer'] ?? '') === $username && AuthController::pending() === null, 'session finalized after OTP');

    echo "8. Export verification (protected data exports)\n";
    $exportSecret = $crypto->decrypt((string)$svc->fetchUserRow('program_officer', $uid)['two_factor_secret']);
    $exportOtp = otpFor($totp, $exportSecret);
    check(!$svc->verifyAction('program_officer', $uid, wrongOtp($exportOtp))['ok'], 'invalid export OTP rejected');
    $svc->clearAttempts('program_officer', $uid);
    check($svc->verifyAction('program_officer', $uid, $exportOtp)['ok'], 'valid export OTP accepted');
    check($svc->verifyAction('program_officer', $uid, $exportOtp)['ok'], 'export OTP reusable within its time step (no replay consumption)');
    check(!tfa_export_granted(), 'export not granted before session flag is set');
    tfa_grant_export();
    check(tfa_export_granted(), 'export granted after tfa_grant_export()');
    $_SESSION[TFA_EXPORT_GRANT_KEY] = time() - 999999;
    check(!tfa_export_granted(), 'export grant expires after the window');
    unset($_SESSION[TFA_EXPORT_GRANT_KEY]);
    $logExport = $pdo->prepare("SELECT COUNT(*) FROM activity_log WHERE actor = :u AND action = '2fa_export_verified'");
    $logExport->execute([':u' => $username]);
    check((int)$logExport->fetchColumn() >= 1, 'export verification security event logged');

    echo "\n{$pass} passed, {$fail} failed\n";
} finally {
    $cleanup = $pdo->prepare('DELETE FROM program_officers WHERE username = :u');
    $cleanup->execute([':u' => $username]);
    $cleanup = $pdo->prepare('DELETE FROM two_factor_recovery_codes WHERE user_type = :t AND user_id = :id');
    $cleanup->execute([':t' => 'program_officer', ':id' => $uid ?? 0]);
    $cleanup = $pdo->prepare('DELETE FROM two_factor_attempts WHERE user_type = :t AND user_id = :id');
    $cleanup->execute([':t' => 'program_officer', ':id' => $uid ?? 0]);
    $cleanup = $pdo->prepare('DELETE FROM activity_log WHERE actor = :u');
    $cleanup->execute([':u' => $username]);
}

exit($fail === 0 ? 0 : 1);
