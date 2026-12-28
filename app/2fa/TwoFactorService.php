<?php
declare(strict_types=1);

namespace App\TwoFactor;

use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

final class TwoFactorService
{
    private array $config;
    private TotpService $totp;
    private ?EncryptionService $crypto = null;
    private RecoveryCodeService $recovery;

    public function __construct(private PDO $pdo, ?array $config = null)
    {
        $this->config = $config ?? (require __DIR__ . '/../../config/2fa.php');
        $this->totp = new TotpService(
            (string)$this->config['issuer'],
            (int)$this->config['period'],
            (int)$this->config['digits'],
            (int)$this->config['window']
        );
        $this->recovery = new RecoveryCodeService($this->pdo);
    }

    private function crypto(): EncryptionService
    {
        return $this->crypto ??= new EncryptionService((string)($this->config['encryption_key'] ?? ''));
    }

    public function totp(): TotpService
    {
        return $this->totp;
    }

    public function recovery(): RecoveryCodeService
    {
        return $this->recovery;
    }

    public function config(): array
    {
        return $this->config;
    }

    public function isEnabled(string $userType, int $userId): bool
    {
        $row = $this->fetchUserRow($userType, $userId);
        return $row && (int)$row['two_factor_enabled'] === 1 && !empty($row['two_factor_secret']);
    }

    /** Start setup: generate + store an encrypted secret (NOT enabled yet). */
    public function beginSetup(string $userType, int $userId, string $accountLabel): array
    {
        $secret = $this->totp->generateSecret();
        $encrypted = $this->crypto()->encrypt($secret);
        [$table, $idCol] = $this->tableFor($userType);

        $sql = "UPDATE {$table}
                SET two_factor_secret = :secret,
                    two_factor_enabled = 0,
                    two_factor_confirmed_at = NULL,
                    last_accepted_totp_counter = NULL
                WHERE {$idCol} = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':secret' => $encrypted, ':id' => $userId]);

        $this->log($userType, $userId, '2fa_setup_started', 'User began 2FA setup');

        return [
            'secret' => $secret,
            'uri' => $this->totp->provisioningUri($secret, $accountLabel),
        ];
    }

    /** Return a pending (unconfirmed) setup's secret and provisioning data, if any. */
    public function pendingSetup(string $userType, int $userId, string $accountLabel): ?array
    {
        $row = $this->fetchUserRow($userType, $userId);
        if (!$row || empty($row['two_factor_secret']) || (int)$row['two_factor_enabled'] === 1) {
            return null;
        }
        $secret = $this->crypto()->decrypt($row['two_factor_secret']);
        return [
            'secret' => $secret,
            'uri' => $this->totp->provisioningUri($secret, $accountLabel),
        ];
    }

    /**
     * Confirm setup with a valid OTP. Activates 2FA and returns recovery codes.
     * @return array{ok:bool,message:string,recovery_codes?:string[]}
     */
    public function confirmSetup(string $userType, int $userId, string $code): array
    {
        $row = $this->fetchUserRow($userType, $userId);
        if (!$row || empty($row['two_factor_secret'])) {
            return ['ok' => false, 'message' => 'No 2FA setup in progress. Start setup again.'];
        }
        if ((int)$row['two_factor_enabled'] === 1) {
            return ['ok' => false, 'message' => 'Two-factor authentication is already enabled.'];
        }

        $secret = $this->crypto()->decrypt($row['two_factor_secret']);
        $counter = $this->totp->verify($secret, $code, null);
        if ($counter === null) {
            $this->log($userType, $userId, '2fa_confirm_failed', 'Invalid OTP during 2FA activation');
            return ['ok' => false, 'message' => 'Invalid authentication code. Please try again.'];
        }

        [$table, $idCol] = $this->tableFor($userType);
        $stmt = $this->pdo->prepare(
            "UPDATE {$table}
             SET two_factor_enabled = 1,
                 two_factor_confirmed_at = NOW(),
                 last_accepted_totp_counter = :ctr
             WHERE {$idCol} = :id"
        );
        $stmt->execute([':ctr' => $counter, ':id' => $userId]);

        $codes = $this->recovery->generate(
            $userType,
            $userId,
            (int)$this->config['recovery_code_count'],
            (int)$this->config['recovery_code_length']
        );
        $this->log($userType, $userId, '2fa_enabled', 'Two-factor authentication enabled');

        return ['ok' => true, 'message' => 'Two-factor authentication enabled.', 'recovery_codes' => $codes];
    }

    /**
     * Verify an OTP for login. Enforces replay protection and rate limiting.
     * @return array{ok:bool,message:string,lockout?:bool}
     */
    public function verifyLogin(string $userType, int $userId, string $code): array
    {
        $lock = $this->lockoutStatus($userType, $userId);
        if ($lock['locked']) {
            return ['ok' => false, 'lockout' => true,
                'message' => 'Too many invalid attempts. Try again in ' . $lock['minutes'] . ' minute(s).'];
        }

        $row = $this->fetchUserRow($userType, $userId);
        if (!$row || (int)$row['two_factor_enabled'] !== 1 || empty($row['two_factor_secret'])) {
            return ['ok' => false, 'message' => 'Two-factor authentication is not enabled for this account.'];
        }

        $secret = $this->crypto()->decrypt($row['two_factor_secret']);
        $lastCounter = isset($row['last_accepted_totp_counter']) ? (int)$row['last_accepted_totp_counter'] : null;
        // Treat 0 as "no counter yet" only when not confirmed; otherwise 0 is a real counter.
        if ($row['last_accepted_totp_counter'] === null) {
            $lastCounter = null;
        }

        $counter = $this->totp->verify($secret, $code, $lastCounter);
        if ($counter === null) {
            $this->recordAttempt($userType, $userId, false);
            $this->log($userType, $userId, '2fa_login_failed', 'Invalid or replayed OTP during login');
            $lock = $this->lockoutStatus($userType, $userId);
            if ($lock['locked']) {
                $this->log($userType, $userId, '2fa_lockout', 'Account locked after repeated invalid OTP attempts');
                return ['ok' => false, 'lockout' => true,
                    'message' => 'Too many invalid attempts. Try again in ' . $lock['minutes'] . ' minute(s).'];
            }
            $remaining = $this->remainingAttempts($userType, $userId);
            return ['ok' => false, 'message' => "Invalid authentication code. {$remaining} attempt(s) remaining."];
        }

        // Replay/advance guard: persist the accepted counter atomically.
        [$table, $idCol] = $this->tableFor($userType);
        $upd = $this->pdo->prepare(
            "UPDATE {$table} SET last_accepted_totp_counter = :ctr
             WHERE {$idCol} = :id AND (last_accepted_totp_counter IS NULL OR last_accepted_totp_counter < :ctr2)"
        );
        $upd->execute([':ctr' => $counter, ':ctr2' => $counter, ':id' => $userId]);
        if ($upd->rowCount() !== 1) {
            $this->recordAttempt($userType, $userId, false);
            return ['ok' => false, 'message' => 'This code was already used. Please wait for a new code.'];
        }

        $this->recordAttempt($userType, $userId, true);
        $this->clearAttempts($userType, $userId);
        $this->log($userType, $userId, '2fa_login_success', 'OTP verified for login');
        return ['ok' => true, 'message' => 'Verified.'];
    }

    /**
     * Verify using a recovery code (login fallback). Consumes the code on success.
     */
    public function verifyRecoveryCode(string $userType, int $userId, string $code): array
    {
        $lock = $this->lockoutStatus($userType, $userId);
        if ($lock['locked']) {
            return ['ok' => false, 'lockout' => true,
                'message' => 'Too many invalid attempts. Try again in ' . $lock['minutes'] . ' minute(s).'];
        }
        if (!$this->isEnabled($userType, $userId) || !$this->recovery->consume($userType, $userId, $code)) {
            $this->recordAttempt($userType, $userId, false);
            $this->log($userType, $userId, '2fa_recovery_failed', 'Invalid recovery code attempt');
            return ['ok' => false, 'message' => 'Invalid or already-used recovery code.'];
        }
        $this->clearAttempts($userType, $userId);
        $this->log($userType, $userId, '2fa_recovery_used', 'Recovery code used for login');
        return ['ok' => true, 'message' => 'Recovery code accepted.'];
    }

    /**
     * Verify an OTP for a sensitive action such as a protected data export.
     * Unlike verifyLogin() it does not advance the replay counter, so one code
     * can confirm several actions inside its time step. Lockout still applies.
     * @return array{ok:bool,message:string,lockout?:bool}
     */
    public function verifyAction(string $userType, int $userId, string $code): array
    {
        $lock = $this->lockoutStatus($userType, $userId);
        if ($lock['locked']) {
            return ['ok' => false, 'lockout' => true,
                'message' => 'Too many invalid attempts. Try again in ' . $lock['minutes'] . ' minute(s).'];
        }

        $row = $this->fetchUserRow($userType, $userId);
        if (!$row || (int)$row['two_factor_enabled'] !== 1 || empty($row['two_factor_secret'])) {
            return ['ok' => false, 'message' => 'Two-factor authentication is not enabled for this account.'];
        }

        $secret = $this->crypto()->decrypt($row['two_factor_secret']);
        if ($this->totp->verify($secret, $code, null) === null) {
            $this->recordAttempt($userType, $userId, false);
            $this->log($userType, $userId, '2fa_export_failed', 'Invalid OTP during export verification');
            $lock = $this->lockoutStatus($userType, $userId);
            if ($lock['locked']) {
                $this->log($userType, $userId, '2fa_lockout', 'Account locked after repeated invalid OTP attempts');
                return ['ok' => false, 'lockout' => true,
                    'message' => 'Too many invalid attempts. Try again in ' . $lock['minutes'] . ' minute(s).'];
            }
            return ['ok' => false, 'message' => 'Invalid authentication code. Please try again.'];
        }

        $this->recordAttempt($userType, $userId, true);
        $this->clearAttempts($userType, $userId);
        $this->log($userType, $userId, '2fa_export_verified', 'OTP verified for data export');
        return ['ok' => true, 'message' => 'Verified.'];
    }

    /**
     * Disable 2FA. Requires current password (verified by caller) AND a valid OTP.
     * Password confirmation already proves identity, so the current time step may
     * be reused even if it was just accepted for login.
     */
    public function disable(string $userType, int $userId, string $code): array
    {
        $row = $this->fetchUserRow($userType, $userId);
        if (!$row || (int)$row['two_factor_enabled'] !== 1 || empty($row['two_factor_secret'])) {
            return ['ok' => false, 'message' => 'Two-factor authentication is not enabled.'];
        }
        $secret = $this->crypto()->decrypt($row['two_factor_secret']);
        if ($this->totp->verify($secret, $code, null) === null) {
            $this->log($userType, $userId, '2fa_disable_failed', 'Invalid OTP while disabling 2FA');
            return ['ok' => false, 'message' => 'Invalid authentication code. 2FA was not disabled.'];
        }

        [$table, $idCol] = $this->tableFor($userType);
        $stmt = $this->pdo->prepare(
            "UPDATE {$table}
             SET two_factor_enabled = 0,
                 two_factor_secret = NULL,
                 two_factor_confirmed_at = NULL,
                 last_accepted_totp_counter = NULL
             WHERE {$idCol} = :id"
        );
        $stmt->execute([':id' => $userId]);
        $this->recovery->deleteAll($userType, $userId);
        $this->log($userType, $userId, '2fa_disabled', 'Two-factor authentication disabled and secret cleared');
        return ['ok' => true, 'message' => 'Two-factor authentication has been disabled.'];
    }

    /**
     * Regenerate recovery codes after identity verification (password + OTP confirmed by caller).
     * @return array{ok:bool,message:string,recovery_codes?:string[]}
     */
    public function regenerateRecoveryCodes(string $userType, int $userId, string $code): array
    {
        $row = $this->fetchUserRow($userType, $userId);
        if (!$row || (int)$row['two_factor_enabled'] !== 1 || empty($row['two_factor_secret'])) {
            return ['ok' => false, 'message' => 'Two-factor authentication is not enabled.'];
        }
        $secret = $this->crypto()->decrypt($row['two_factor_secret']);
        if ($this->totp->verify($secret, $code, null) === null) {
            return ['ok' => false, 'message' => 'Invalid authentication code. Codes were not regenerated.'];
        }
        $codes = $this->recovery->generate(
            $userType,
            $userId,
            (int)$this->config['recovery_code_count'],
            (int)$this->config['recovery_code_length']
        );
        $this->log($userType, $userId, '2fa_recovery_regenerated', 'Recovery codes regenerated');
        return ['ok' => true, 'message' => 'Recovery codes regenerated.', 'recovery_codes' => $codes];
    }

    public function remainingRecoveryCodes(string $userType, int $userId): int
    {
        return $this->recovery->remainingCount($userType, $userId);
    }

    // ---------------- rate limiting / lockout ----------------

    public function recordAttempt(string $userType, int $userId, bool $success): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO two_factor_attempts (user_type, user_id, ip_address, success)
             VALUES (:t, :id, :ip, :ok)'
        );
        $stmt->execute([
            ':t' => $userType,
            ':id' => $userId,
            ':ip' => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            ':ok' => $success ? 1 : 0,
        ]);
    }

    public function clearAttempts(string $userType, int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM two_factor_attempts WHERE user_type = :t AND user_id = :id'
        );
        $stmt->execute([':t' => $userType, ':id' => $userId]);
    }

    /** @return array{locked:bool,minutes:int} */
    public function lockoutStatus(string $userType, int $userId): array
    {
        $max = (int)$this->config['max_attempts'];
        $lockoutMin = (int)$this->config['lockout_minutes'];
        $windowStart = new DateTimeImmutable("-{$lockoutMin} minutes");
        $ws = $windowStart->format('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS fails, MAX(attempted_at) AS last_at
             FROM two_factor_attempts
             WHERE user_type = :t AND user_id = :id AND success = 0 AND attempted_at >= :ws"
        );
        $stmt->execute([':t' => $userType, ':id' => $userId, ':ws' => $ws]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $fails = (int)($row['fails'] ?? 0);
        if ($fails < $max) {
            return ['locked' => false, 'minutes' => 0];
        }
        $last = new DateTimeImmutable((string)$row['last_at']);
        $unlockAt = $last->modify("+{$lockoutMin} minutes");
        $now = new DateTimeImmutable();
        if ($now >= $unlockAt) {
            return ['locked' => false, 'minutes' => 0];
        }
        $mins = (int)ceil(($unlockAt->getTimestamp() - $now->getTimestamp()) / 60);
        return ['locked' => true, 'minutes' => max(1, $mins)];
    }

    private function remainingAttempts(string $userType, int $userId): int
    {
        $max = (int)$this->config['max_attempts'];
        $lockoutMin = (int)$this->config['lockout_minutes'];
        $ws = (new DateTimeImmutable("-{$lockoutMin} minutes"))->format('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM two_factor_attempts
             WHERE user_type = :t AND user_id = :id AND success = 0 AND attempted_at >= :ws"
        );
        $stmt->execute([':t' => $userType, ':id' => $userId, ':ws' => $ws]);
        $fails = (int)$stmt->fetchColumn();
        return max(0, $max - $fails);
    }

    // ---------------- helpers ----------------

    public function fetchUserRow(string $userType, int $userId): ?array
    {
        [$table, $idCol] = $this->tableFor($userType);
        $stmt = $this->pdo->prepare("SELECT * FROM {$table} WHERE {$idCol} = :id LIMIT 1");
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Map a logical user type to its table/id column. Whitelisted to prevent SQL injection. */
    public function tableFor(string $userType): array
    {
        return match ($userType) {
            'program_officer' => ['program_officers', 'id'],
            'parish' => ['parish_users', 'id'],
            default => throw new RuntimeException('Unsupported user type for 2FA.'),
        };
    }

    public function log(string $userType, int $userId, string $action, string $details): void
    {
        try {
            [$table, $idCol] = $this->tableFor($userType);
            $lookup = $this->pdo->prepare("SELECT username FROM {$table} WHERE {$idCol} = :id LIMIT 1");
            $lookup->execute([':id' => $userId]);
            $actor = substr((string)($lookup->fetchColumn() ?: $userId), 0, 50);

            $stmt = $this->pdo->prepare(
                'INSERT INTO activity_log (brand_id, actor, actor_role, module, action, details, year, ip_address)
                 VALUES (NULL, :actor, :role, :module, :action, :details, :year, :ip)'
            );
            $stmt->execute([
                ':actor' => $actor,
                ':role' => $userType,
                ':module' => 'Security',
                ':action' => $action,
                ':details' => substr($details, 0, 255),
                ':year' => (int)date('Y'),
                ':ip' => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            ]);
        } catch (Throwable $e) {
            // Never break auth flow because of logging.
        }
    }
}
