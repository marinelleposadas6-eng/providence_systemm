<?php
require '../config/session.php';
require '../config/db.php';
require '../config/email_login.php';

$pending = $_SESSION['email_login_pending'] ?? null;
$error = '';
$notice = '';
$expired = false;
$return_to = is_array($pending) && ($pending['destination'] ?? '') === 'common'
    ? 'login.php'
    : 'login_program_officer.php';

if (!is_array($pending)
    || !in_array($pending['destination'] ?? '', ['common', 'program_officer'], true)
    || (int)($pending['started_at'] ?? 0) < time() - 300
) {
    unset($_SESSION['email_login_pending'], $_SESSION['email_login_csrf']);
    $pending = null;
    $expired = true;
}

if ($pending && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    $stored_csrf = (string)($_SESSION['email_login_csrf'] ?? '');
    if ($stored_csrf === '' || !hash_equals($stored_csrf, $csrf)) {
        $error = 'Your verification request expired. Please try again.';
    } elseif (trim((string)($pending['email'] ?? '')) === '') {
        $email = is_scalar($_POST['email'] ?? null) ? trim((string)$_POST['email']) : '';
        $send_result = sendProgramOfficerLoginCode($email);
        if ($send_result['success']) {
            $notice = 'A verification code has been sent to your email address.';
        } else {
            $error = $send_result['message'];
        }
    } elseif ((int)($pending['code_expires_at'] ?? 0) < time()) {
        unset($_SESSION['email_login_pending'], $_SESSION['email_login_csrf']);
        $pending = null;
        $expired = true;
        $error = 'Your verification code expired. Please sign in again.';
    } elseif ((int)($pending['attempts'] ?? 0) >= 5) {
        unset($_SESSION['email_login_pending'], $_SESSION['email_login_csrf']);
        $pending = null;
        $expired = true;
        $error = 'Too many incorrect codes. Please sign in again.';
    } else {
        $code = is_scalar($_POST['code'] ?? null) ? trim((string)$_POST['code']) : '';
        $code_hash = (string)($pending['code_hash'] ?? '');
        if (!preg_match('/^\d{6}$/D', $code) || $code_hash === '' || !password_verify($code, $code_hash)) {
            $_SESSION['email_login_pending']['attempts'] = (int)$pending['attempts'] + 1;
            if ($_SESSION['email_login_pending']['attempts'] >= 5) {
                unset($_SESSION['email_login_pending'], $_SESSION['email_login_csrf']);
                $pending = null;
                $expired = true;
                $error = 'Too many incorrect codes. Please sign in again.';
            } else {
                $error = 'The code is incorrect. Check your email and try again.';
            }
        } else {
            $user_id = (int)$pending['user_id'];
            $stmt = $conn->prepare("SELECT * FROM program_officers WHERE id = ?");
            $user = null;
            if ($stmt) {
                $stmt->bind_param('i', $user_id);
                if ($stmt->execute()) {
                    $result = $stmt->get_result();
                    $user = $result ? $result->fetch_assoc() : null;
                }
                $stmt->close();
            }

            if (!$user) {
                $error = 'Unable to load your account. Please sign in again.';
                unset($_SESSION['email_login_pending'], $_SESSION['email_login_csrf']);
                $pending = null;
                $expired = true;
            } else {
                $stored_email = trim((string)($user['login_email'] ?? ''));
                $verified_email = (string)$pending['email'];
                if ($stored_email !== '' && !hash_equals($stored_email, $verified_email)) {
                    $error = 'The email address on your account has changed. Please sign in again.';
                    unset($_SESSION['email_login_pending'], $_SESSION['email_login_csrf']);
                    $pending = null;
                    $expired = true;
                } elseif ($stored_email === '') {
                    $update = $conn->prepare("UPDATE program_officers SET login_email = ? WHERE id = ? AND (login_email IS NULL OR login_email = '')");
                    if (!$update) {
                        $error = 'Unable to save your verified email address.';
                    } else {
                        $update->bind_param('si', $verified_email, $user_id);
                        if (!$update->execute() || $update->affected_rows !== 1) {
                            $error = 'Unable to save your verified email address. Please sign in again.';
                        }
                        $update->close();
                    }
                }

                if ($error === '') {
                    $stmt = $conn->prepare("SELECT * FROM program_officers WHERE id = ?");
                    $user = null;
                    if ($stmt) {
                        $stmt->bind_param('i', $user_id);
                        if ($stmt->execute()) {
                            $result = $stmt->get_result();
                            $user = $result ? $result->fetch_assoc() : null;
                        }
                        $stmt->close();
                    }

                    if (!$user) {
                        $error = 'Unable to complete sign-in. Please try again.';
                    } else {
                        $destination = $pending['destination'];
                        session_regenerate_id(true);
                        $_SESSION = ['_last_regenerated' => time()];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['full_name'] = $user['full_name'] ?? '';
                        $_SESSION['user_type'] = 'program_officer';
                        $_SESSION['program_officer'] = $user['username'];
                        $_SESSION['user_id'] = (int)$user['id'];
                        $_SESSION['user_role'] = $user['role'] ?? 'officer';
                        if (($user['role'] ?? 'officer') === 'officer' && !empty($user['brand_id'])) {
                            setCurrentBrandId((int)$user['brand_id']);
                        }

                        if ($destination === 'program_officer') {
                            header('Location: ../program_officer/dashboard.php');
                        } else {
                            header('Location: ../dashboard.php');
                        }
                        exit();
                    }
                }
            }
        }
    }
}

$pending = $_SESSION['email_login_pending'] ?? $pending;
$email = is_array($pending) ? (string)($pending['email'] ?? '') : '';
$username = is_array($pending) ? (string)($pending['username'] ?? '') : '';
$error = trim((string)$error);
$notice = trim((string)$notice);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link rel="stylesheet" href="../styles/style.css?v=3">
    <?php echo systemThemeCss(); ?>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-header">
            <img src="../<?php echo htmlspecialchars(systemLogoPath()); ?>" alt="<?php echo htmlspecialchars(systemLogoAlt()); ?>" class="logo">
            <h1>Email Verification</h1>
            <p><?php echo htmlspecialchars(systemFullName()); ?></p>
        </div>
        <div class="login-body">
            <?php if ($error !== ''): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($notice !== ''): ?>
                <div class="alert-success"><?php echo htmlspecialchars($notice); ?></div>
            <?php endif; ?>
            <?php if ($expired || !$pending): ?>
                <p>Your sign-in session has expired. Please sign in again.</p>
                <a class="btn-login" href="<?php echo htmlspecialchars($return_to); ?>">Return to Sign In</a>
            <?php elseif ($email === ''): ?>
                <p>Enter the email address where you want to receive program officer sign-in codes.</p>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['email_login_csrf'] ?? ''); ?>">
                    <div class="form-group">
                        <label for="email">Email address</label>
                        <div class="input-wrapper">
                            <input type="email" id="email" name="email" maxlength="254" autocomplete="email" required autofocus>
                        </div>
                    </div>
                    <button type="submit" class="btn-login">Send Verification Code</button>
                </form>
            <?php else: ?>
                <p>Enter the six-digit code sent to <?php echo htmlspecialchars($email); ?>. The code expires in five minutes.</p>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['email_login_csrf'] ?? ''); ?>">
                    <div class="form-group">
                        <label for="code">Email verification code</label>
                        <div class="input-wrapper">
                            <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
                        </div>
                    </div>
                    <button type="submit" class="btn-login">Verify and Sign In</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
