-- Two-Factor Authentication (TOTP) schema
-- Run against the `providence_system` database.

ALTER TABLE program_officers
    ADD COLUMN IF NOT EXISTS two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS two_factor_secret TEXT NULL,
    ADD COLUMN IF NOT EXISTS two_factor_confirmed_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS last_accepted_totp_counter BIGINT NULL;

ALTER TABLE parish_users
    ADD COLUMN IF NOT EXISTS two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS two_factor_secret TEXT NULL,
    ADD COLUMN IF NOT EXISTS two_factor_confirmed_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS last_accepted_totp_counter BIGINT NULL;

CREATE TABLE IF NOT EXISTS two_factor_recovery_codes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_type VARCHAR(32) NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tfa_rc_user (user_type, user_id),
    INDEX idx_tfa_rc_used (user_type, user_id, used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS two_factor_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_type VARCHAR(32) NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    ip_address VARCHAR(45) NOT NULL DEFAULT '',
    success TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tfa_attempt_user_time (user_type, user_id, attempted_at),
    INDEX idx_tfa_attempt_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
