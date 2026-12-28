# Two-Factor Authentication (TOTP / RFC 6238)

Google Authenticator-compatible 2FA for the Providence Scholarship System. Works alongside the existing username/password login for program officers and parish users; accounts without 2FA enabled sign in exactly as before.

## Installation

1. Install PHP 8.2+, MySQL/MariaDB, and Composer.
2. From the project root:
   ```sh
   composer install
   ```
   Dependencies: `spomky-labs/otphp` ^11.3 (RFC 6238 TOTP), `chillerlan/php-qrcode` ^5.0 (local QR rendering).
3. Apply the migration to the application database:
   ```sh
   mysql -u <db_user> -p providence_system < migrations/002_two_factor_auth.sql
   ```
   The migration adds `two_factor_enabled`, `two_factor_secret`, `two_factor_confirmed_at`, and `last_accepted_totp_counter` to `program_officers` and `parish_users`, and creates `two_factor_recovery_codes` and `two_factor_attempts`. On MariaDB 11.8+/MySQL 8.0.29+ it is safe to re-run (`ADD COLUMN IF NOT EXISTS`).
4. Create the encryption key (32 random bytes, base64) and keep it **outside the database and out of version control**:
   ```sh
   php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
   ```
   Set it either in the environment as `TFA_ENCRYPTION_KEY`, or put the returned string in the gitignored `config/2fa_key.php`:
   ```php
   <?php
   return 'your-base64-key-here';
   ```
   Without a valid key, 2FA setup and login verification refuse to run rather than storing secrets insecurely. Back up this key: losing it makes existing encrypted TOTP secrets unrecoverable (affected users must have 2FA reset by an administrator).

### Optional configuration (`config/2fa.php` / environment)

| Setting | Env var | Default | Meaning |
|---|---|---|---|
| `issuer` | `TFA_ISSUER` | `Providence Scholarship System` | Label shown in authenticator apps |
| `period` | — | `30` | TOTP time step in seconds (RFC 6238) |
| `digits` | — | `6` | OTP length |
| `window` | — | `1` | Accept codes from ±1 time step for clock drift |
| `recovery_code_count` | — | `10` | Backup codes per activation |
| `recovery_code_length` | — | `8` | Characters per group; codes shown as `XXXXXXXX-XXXXXXXX` |
| `max_attempts` | — | `5` | Failed attempts before temporary lockout |
| `lockout_minutes` | — | `15` | Lockout duration |
| `export_grant_seconds` | — | `300` | Seconds a verified session stays unlocked for protected exports |
| `encryption_key` | `TFA_ENCRYPTION_KEY` | — | Base64 32-byte AES-256-GCM key (required) |

Database credentials default to `localhost` / `providence_system` / `root` / empty password and can be overridden with `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` (see `config/database.php`).

## Routes and forms

All POST routes require a valid CSRF token (`_csrf`) from `App\TwoFactor\Csrf`; invalid tokens return HTTP 403.

| Route | Method | Purpose |
|---|---|---|
| `program_officer/account.php`, `parish/account.php` | GET | Account settings entry point → "Manage 2FA" |
| `auth/2fa_settings.php` | GET | Account Security Settings: status, enable link, recovery-code regeneration, disable 2FA |
| `auth/2fa_settings.php` | POST | `action=regenerate` or `action=disable`; requires `_csrf`, `password`, `code` (6-digit OTP) |
| `auth/2fa_setup.php` | GET | QR Code Setup / Verify Authenticator / one-time recovery codes display |
| `auth/2fa_setup.php` | POST | `action=start` (generate secret + QR), `action=confirm` (`code`); requires `_csrf` |
| `auth/login.php`, `auth/login_program_officer.php`, `auth/login_parish.php` | POST | Step 1: existing password login; if 2FA enabled, stages pending challenge and redirects to `2fa_verify.php` |
| `auth/2fa_verify.php` | GET | Two-Factor Login screen (OTP or recovery code) |
| `auth/2fa_verify.php` | POST | `mode=totp` (`code`) or `mode=recovery` (`code`); requires `_csrf`; regenerates session on success |
| `auth/2fa_export_verify.php` | POST | AJAX TOTP check before a protected export; requires `_csrf`; flags the session on success (JSON response) |

Pending OTP challenges expire after 10 minutes (`AuthController::pending()`). `app/2fa/`, `config/`, and `partials/` are blocked from direct HTTP requests by `.htaccess`.

## Integration into an existing login script

The existing password check is unchanged. After `password_verify()` succeeds and before setting the authenticated session keys, call `tfa_begin_login()`:

```php
require_once __DIR__ . '/../app/2fa/bootstrap.php';

if (password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION = ['_last_regenerated' => time()];

    $challenge = tfa_begin_login($user, 'program_officer', '../dashboard.php');
    if ($challenge !== null) {
        header('Location: ' . $challenge);
        exit();
    }
    // ... existing session setup and redirect
}
```

Use `'program_officer'` for `program_officers` and `'parish'` for `parish_users`. `tfa_begin_login()` returns `null` when 2FA is disabled, so the normal login path continues untouched. On OTP success, `AuthController::finalizeLogin()` regenerates the session ID again and restores the same session keys the original login script sets.

## Protected data exports (Excel / PDF)

Accounts with 2FA enabled must verify an authenticator code before downloading protected exports; accounts without 2FA are unaffected. Covered exports:

| Page | Export |
|---|---|
| `program_officer/scholars.php` | Masterlist PDF (`export_scholars_pdf.php`) and Excel |
| `program_officer/graduates.php` | Excel |
| `program_officer/renewals.php` | Excel |
| `program_officer/tuition.php` | Excel |
| `program_officer/monitoring.php` | Excel |
| `parish/scholars.php` | Excel |

Flow:

1. Export buttons carry the class `js-export-totp`. `partials/totp_export_modal.php` (included once per page) renders a "Verify to Export" modal — reusing the dashboard's `modal-backdrop`/`modal-card` styles — only when the signed-in account has 2FA enabled; otherwise the links stay plain.
2. The modal posts the code to `auth/2fa_export_verify.php` (CSRF-protected, JSON response). On success the session is flagged via `tfa_grant_export()` and the modal triggers the original export URL.
3. Every export endpoint calls `tfa_require_export()` (from `app/2fa/bootstrap.php`) before streaming data. It passes accounts without 2FA, and accounts whose session was verified within `export_grant_seconds` (default 300 s); otherwise it returns HTTP 403. This also blocks direct/bookmarked export URLs, so the guard does not depend on JavaScript.
4. Verification uses `TwoFactorService::verifyAction()`: unlike `verifyLogin()` it does not advance `last_accepted_totp_counter`, so one code can confirm several actions inside its time step. The shared attempt/lockout rate limit still applies, and `2fa_export_verified` / `2fa_export_failed` events are written to `activity_log`.

To protect a new export endpoint: call `tfa_require_export()` inside its export branch, add `js-export-totp` to its button, and include `partials/totp_export_modal.php` on the page.

## Security design

- **Secret generation and storage**: `TotpService` uses `OTPHP\TOTP::generate()` (CSPRNG Base32, unique per user). Secrets are encrypted with AES-256-GCM via `EncryptionService` (random IV + authentication tag) using a key kept outside the DB; setup stays inactive until a valid OTP confirms enrollment.
- **Verification**: `TotpService::verify()` compares OTPs with `hash_equals()` across `[-window, +window]` time steps and returns the matched counter. `TwoFactorService::verifyLogin()` atomically advances `last_accepted_totp_counter`, rejecting any counter `<=` the last accepted one so codes cannot be replayed.
- **Rate limiting**: `two_factor_attempts` records failed verifications; after `max_attempts` within `lockout_minutes`, OTP and recovery-code checks are refused until the window expires (shared by login and export verification). Successful verification clears the counter.
- **Export step-up**: protected exports require a recent OTP verification stored as a session timestamp (`2fa_export_ok`), re-checked server-side on every export request; the grant is wiped on login and logout.
- **Recovery codes**: 10 random codes (32-char alphabet without ambiguous characters), displayed once on activation or regeneration, stored only as `password_hash()` values, consumed atomically via `used_at IS NULL`, and invalidated on regeneration or disable.
- **Sessions and cookies**: `config/session.php` sets `HttpOnly`, `SameSite=Lax`, and `Secure` on HTTPS (off for localhost development); session IDs are regenerated at password acceptance and again after OTP acceptance. All forms carry per-session CSRF tokens.
- **Logging and input**: `activity_log` records 2FA security events using the username as actor, never secrets or OTPs. All inputs are validated server-side (6-digit OTP, bounded code length, whitelisted user types, prepared PDO statements). Direct access to `app/2fa/` is denied.

## Testing

Run the integration suite from the project root (uses a temporary user it deletes on exit):

```sh
php tests/two_factor_test.php
```

It covers: AES-256-GCM roundtrip and tamper rejection, RFC 6238 test vector (`T=59` → `287082`), valid/invalid/expired/replayed OTPs and clock-drift window, encrypted-at-rest secrets, setup confirmation, lockout after repeated invalid attempts, recovery code hashing, single-use consumption, regeneration invalidating old codes, disable clearing the secret and logging the event, and login challenge staging/finalization.

Manual browser checks:

1. Sign in → **My Account → Manage 2FA → Enable Two-Factor Authentication**; scan the QR code or enter the manual key in Google Authenticator, then enter the current 6-digit code. Save the 10 recovery codes shown once.
2. Sign out and sign in again: password alone redirects to the OTP screen; a wrong code shows an error; the correct code signs in.
3. Re-enter a code from the same 30-second window after using it: rejected as replay. Wait for the next window to sign in again.
4. Enter 5 wrong codes: temporary lockout message; wait `lockout_minutes` (or clear `two_factor_attempts` for the test user) to retry.
5. On the OTP screen choose **Use a recovery code instead**, enter one code, then try it a second time (rejected). Confirm the remaining count drops on `auth/2fa_settings.php`.
6. On `auth/2fa_settings.php`, regenerate codes with password + current OTP (old codes stop working), then disable 2FA with password + current OTP (secret and codes cleared, event in `activity_log`).
