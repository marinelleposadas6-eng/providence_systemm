<?php
declare(strict_types=1);

namespace App\TwoFactor;

use PDO;

final class RecoveryCodeService
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Generate one-time recovery codes. Returns the PLAIN codes (show once).
     * Stores only password_hash() values in the database.
     *
     * @return string[]
     */
    public function generate(string $userType, int $userId, int $count = 10, int $groupLength = 8): array
    {
        $this->deleteAll($userType, $userId);
        $plain = [];
        $stmt = $this->pdo->prepare(
            'INSERT INTO two_factor_recovery_codes (user_type, user_id, code_hash) VALUES (:t, :id, :h)'
        );
        for ($i = 0; $i < $count; $i++) {
            $code = $this->newCode($groupLength);
            $plain[] = $code;
            $stmt->execute([
                ':t' => $userType,
                ':id' => $userId,
                ':h' => password_hash($code, PASSWORD_DEFAULT),
            ]);
        }
        return $plain;
    }

    /**
     * Attempt to consume a recovery code. Returns true if valid (and marks it used).
     * Each code can be used only once.
     */
    public function consume(string $userType, int $userId, string $input): bool
    {
        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input));
        if ($normalized === '' || strlen($normalized) < 8) {
            return false;
        }
        // Reformat to stored grouping (XXXX-XXXX) for consistent verification.
        $formatted = substr($normalized, 0, 4) . '-' . substr($normalized, 4, 8);

        $stmt = $this->pdo->prepare(
            'SELECT id, code_hash FROM two_factor_recovery_codes
             WHERE user_type = :t AND user_id = :id AND used_at IS NULL'
        );
        $stmt->execute([':t' => $userType, ':id' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            if (password_verify($formatted, $row['code_hash'])) {
                // Atomic consume: only succeeds if still unused.
                $upd = $this->pdo->prepare(
                    'UPDATE two_factor_recovery_codes SET used_at = NOW()
                     WHERE id = :rid AND used_at IS NULL'
                );
                $upd->execute([':rid' => $row['id']]);
                return $upd->rowCount() === 1;
            }
        }
        return false;
    }

    public function remainingCount(string $userType, int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM two_factor_recovery_codes WHERE user_type = :t AND user_id = :id AND used_at IS NULL'
        );
        $stmt->execute([':t' => $userType, ':id' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function deleteAll(string $userType, int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM two_factor_recovery_codes WHERE user_type = :t AND user_id = :id'
        );
        $stmt->execute([':t' => $userType, ':id' => $userId]);
    }

    private function newCode(int $groupLength): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no ambiguous chars
        $chars = '';
        $max = strlen($alphabet) - 1;
        for ($i = 0; $i < ($groupLength * 2); $i++) {
            $chars .= $alphabet[random_int(0, $max)];
        }
        return substr($chars, 0, $groupLength) . '-' . substr($chars, $groupLength, $groupLength);
    }
}
