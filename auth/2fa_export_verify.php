<?php
declare(strict_types=1);

/**
 * AJAX endpoint backing the export TOTP modal (partials/totp_export_modal.php).
 * Verifies the signed-in user's authenticator code before a protected data
 * export (Excel/PDF). On success it flags the session so export requests pass
 * tfa_require_export() for the configured grant window.
 */
require __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../app/2fa/bootstrap.php';
require_once __DIR__ . '/../app/2fa/Csrf.php';

use App\TwoFactor\Csrf;

header('Content-Type: application/json; charset=UTF-8');

function tfa_export_respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    tfa_export_respond(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

$csrf = isset($_POST['_csrf']) && is_string($_POST['_csrf']) ? $_POST['_csrf'] : null;
if (!Csrf::validate($csrf)) {
    tfa_export_respond(['ok' => false, 'message' => 'Invalid CSRF token. Please refresh the page and try again.'], 403);
}

$identity = tfa_current_identity();
if ($identity === null) {
    tfa_export_respond(['ok' => false, 'message' => 'Your session expired. Please sign in again.'], 401);
}

if (!tfa_configured()) {
    tfa_export_respond(['ok' => false, 'message' => 'Two-factor authentication is not configured on this server. Contact an administrator.'], 503);
}

$code = trim((string)($_POST['code'] ?? ''));
if ($code === '' || strlen($code) > 64) {
    tfa_export_respond(['ok' => false, 'message' => 'Please enter a valid authentication code.']);
}

$result = tfa_service()->verifyAction($identity['user_type'], (int)$identity['user_id'], $code);
if ($result['ok']) {
    tfa_grant_export();
    tfa_export_respond(['ok' => true, 'message' => 'Verified. Starting download...']);
}
tfa_export_respond(['ok' => false, 'message' => (string)$result['message']], !empty($result['lockout']) ? 429 : 200);