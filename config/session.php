<?php
date_default_timezone_set('Asia/Manila');

if (ob_get_level() === 0) {
    ob_start();
}

$sessionPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'sessions';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}
// Ensure session save path is writable; fall back to PHP default if not.
if (is_dir($sessionPath) && is_writable($sessionPath)) {
    session_save_path($sessionPath);
}

// On local development (localhost or 127.0.0.1) allow non-secure cookies.
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
$is_local = (strpos($host, 'localhost') !== false) || (strpos($host, '127.0.0.1') !== false);
$secure_cookie = ($is_local) ? false : (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');

session_set_cookie_params([
    'lifetime' => 7 * 24 * 60 * 60,
    'path' => '/',
    'domain' => '',
    'secure' => $secure_cookie,
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    // A session file that cannot be decoded (e.g. left half-written by a
    // crashed request) makes session_start() emit a warning and silently drop
    // the user. Catch that case and hand out a clean session instead.
    $session_decode_failed = false;
    set_error_handler(function ($errno, $errstr) use (&$session_decode_failed) {
        if (stripos($errstr, 'Failed to decode session object') !== false) {
            $session_decode_failed = true;
            return true;
        }
        return false;
    });
    session_start();
    restore_error_handler();

    if ($session_decode_failed) {
        // PHP tore the unreadable session down and rolled a fresh session id.
        // Start it again so the request continues with an empty session.
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        } else {
            session_regenerate_id(true);
        }
        $_SESSION = [];
    }
}

// Only regenerate the session id periodically to reduce fixation risk.
// Avoid regenerating for brand-new sessions to prevent accidental data loss
// on immediate redirects after login.
if (!isset($_SESSION['_last_regenerated'])) {
    $_SESSION['_last_regenerated'] = time();
} else {
    if ((time() - $_SESSION['_last_regenerated']) > 3600) {
        session_regenerate_id(true);
        $_SESSION['_last_regenerated'] = time();
    }
}

// Identity of the signed-in user, for display in the Account section.
function currentUsername() {
    $u = trim((string)($_SESSION['username'] ?? ''));
    return $u !== '' ? $u : '';
}

function currentUserDisplayName() {
    $full = trim((string)($_SESSION['full_name'] ?? ''));
    if ($full !== '') {
        return $full;
    }
    $parish = trim((string)($_SESSION['parish_name'] ?? ''));
    if ($parish !== '') {
        return $parish;
    }
    $user = currentUsername();
    return $user !== '' ? $user : 'Unknown user';
}

function currentUserRoleLabel() {
    if (($_SESSION['user_type'] ?? '') === 'parish') {
        return 'Parish Officer';
    }
    $role = trim((string)($_SESSION['user_role'] ?? 'officer'));
    if ($role === 'admin') return 'Administrator';
    if ($role === 'finance') return 'Finance Officer';
    return 'Program Officer';
}

function isFinanceOfficer() {
    return ($_SESSION['user_role'] ?? '') === 'finance';
}
