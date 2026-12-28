<?php
declare(strict_types=1);

require __DIR__ . '/../config/session.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../app/2fa/bootstrap.php';
require __DIR__ . '/../app/2fa/Csrf.php';

use App\TwoFactor\AuthController;
use App\TwoFactor\Csrf;

$pending = AuthController::pending();
if ($pending === null) {
    header('Location: login.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $code = trim((string)($_POST['code'] ?? ''));
    $mode = (($_POST['mode'] ?? 'totp') === 'recovery') ? 'recovery' : 'totp';

    if (!tfa_configured()) {
        $error = 'Two-factor authentication is not configured on this server. Contact an administrator.';
    } elseif ($code === '' || strlen($code) > 64) {
        $error = 'Please enter a valid authentication code.';
    } else {
        $svc = tfa_service();
        $result = $mode === 'recovery'
            ? $svc->verifyRecoveryCode($pending['user_type'], (int)$pending['user_id'], $code)
            : $svc->verifyLogin($pending['user_type'], (int)$pending['user_id'], $code);
        if ($result['ok']) {
            (new AuthController($svc))->finalizeLogin($pending);
            $redirect = (string)($pending['redirect'] ?? '../dashboard.php');
            if (strpos($redirect, '../') !== 0 || strpos($redirect, '\\') !== false || preg_match('/[\r\n]/', $redirect)) {
                $redirect = '../dashboard.php';
            }
            header('Location: ' . $redirect);
            exit();
        }
        $error = (string)$result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Verification | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link rel="stylesheet" href="../styles/style.css?v=3">
    <link rel="stylesheet" href="../styles/otp-input.css?v=1">
    <?php echo systemThemeCss(); ?>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-header">
            <img src="../<?php echo htmlspecialchars(systemLogoPath()); ?>" alt="<?php echo htmlspecialchars(systemLogoAlt()); ?>" class="logo">
            <h1>Two-Factor Verification</h1>
            <p>Enter the 6-digit code from your authenticator app to finish signing in as <strong><?php echo htmlspecialchars((string)($pending['username'] ?? '')); ?></strong>.</p>
        </div>
        <div class="login-body">
            <?php if ($error !== ''): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <?php echo Csrf::field(); ?>
                <input type="hidden" name="mode" value="totp">
                <div class="form-group">
                    <label for="totp_code">Authentication Code</label>
                    <div class="otp-input otp-input--dark" id="loginOtp">
                        <input type="hidden" name="code" value="">
                        <input type="text" id="totp_code" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Authentication code, digit 1 of 6" required autofocus>
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Authentication code, digit 2 of 6" required>
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Authentication code, digit 3 of 6" required>
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Authentication code, digit 4 of 6" required>
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Authentication code, digit 5 of 6" required>
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Authentication code, digit 6 of 6" required>
                    </div>
                </div>
                <button type="submit" class="btn-login">Verify &amp; Sign In</button>
            </form>

            <details style="margin-top:18px;color:#d1fae5;font-size:13px;">
                <summary style="cursor:pointer;">Use a recovery code instead</summary>
                <form method="POST" action="" style="margin-top:14px;">
                    <?php echo Csrf::field(); ?>
                    <input type="hidden" name="mode" value="recovery">
                    <div class="form-group">
                        <label for="recovery_code">Recovery Code</label>
                        <div class="input-wrapper">
                            <input type="text" id="recovery_code" name="code" maxlength="32"
                                   placeholder="XXXX-XXXX" autocomplete="off" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-login">Use Recovery Code</button>
                </form>
            </details>

            <p style="margin-top:20px;text-align:center;">
                <a href="logout.php" style="color:#86efac;font-size:13px;">Use a different account</a>
            </p>

            <div class="footer-text">
                <?php echo systemFooter(); ?>
            </div>
        </div>
    </div>
    <script src="../js/otp-input.js?v=1"></script>
    <script>
        (function () {
            var otp = document.getElementById('loginOtp');
            if (!otp) return;
            // Auto-submit as soon as the sixth digit is entered.
            otp.addEventListener('otp:complete', function () {
                var form = otp.closest('form');
                if (!form) return;
                if (form.requestSubmit) form.requestSubmit();
                else form.submit();
            });
        })();
    </script>
</body>
</html>
