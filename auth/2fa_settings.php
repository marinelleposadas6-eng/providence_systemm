<?php
declare(strict_types=1);

require __DIR__ . '/../config/session.php';
require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/scholars_functions.php';
require __DIR__ . '/../app/2fa/bootstrap.php';
require __DIR__ . '/../app/2fa/Csrf.php';

use App\TwoFactor\Csrf;
use App\TwoFactor\TwoFactorController;

$identity = tfa_current_identity();
if ($identity === null) {
    header('Location: login.php');
    exit();
}

$controller = new TwoFactorController(tfa_service());
$type = $identity['user_type'];
$userId = $identity['user_id'];
$error = '';
$message = '';
$recoveryCodes = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['action'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $code = trim((string)($_POST['code'] ?? ''));

    if (!tfa_verify_password($password, $identity)) {
        $error = 'Incorrect password.';
    } elseif (!preg_match('/^\d{6}$/', $code)) {
        $error = 'Enter the 6-digit code from your authenticator app.';
    } elseif ($action === 'disable') {
        $result = $controller->disable($type, $userId, $code);
        if ($result['ok']) {
            $message = (string)$result['message'];
        } else {
            $error = (string)$result['message'];
        }
    } elseif ($action === 'regenerate') {
        $result = $controller->regenerateRecoveryCodes($type, $userId, $code);
        if ($result['ok']) {
            $recoveryCodes = (array)($result['recovery_codes'] ?? []);
            $message = 'New recovery codes generated. Save them now; the old codes no longer work.';
        } else {
            $error = (string)$result['message'];
        }
    }
}

$status = $controller->status($type, $userId);
$row = tfa_service()->fetchUserRow($type, $userId);
$confirmedAt = (string)($row['two_factor_confirmed_at'] ?? '');
$setupPending = !$status['enabled'] && !empty($row['two_factor_secret']);
$backLink = ($type === 'parish') ? '../parish/account.php' : '../program_officer/account.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Security Settings | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    <style>
        .security-page { max-width: 780px; margin: 0 auto; }
        .security-card { background:#fff; border:1px solid #e5e7eb; border-radius:16px; box-shadow:0 1px 3px rgba(0,0,0,0.06); margin-bottom:20px; overflow:hidden; }
        .security-card-head { display:flex; align-items:center; gap:14px; padding:16px 24px; border-bottom:1px solid #eef2ee; background:#f8faf8; }
        .security-card-head .icon { width:40px; height:40px; border-radius:10px; background:#e8f5e9; color:#1b5e20; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .security-card-head h2 { color:#1b5e20; font-size:16px; font-weight:700; margin:0; }
        .security-card-head p { color:#6b7280; font-size:12.5px; margin:2px 0 0; }
        .security-card-body { padding:24px; }
        .form-label { font-size:13px; font-weight:600; color:#374151; }
        .recovery-list { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:8px; padding:0; list-style:none; margin:16px 0; }
        .recovery-list li { font-family:monospace; font-size:15px; padding:10px; background:#f8fafc; border:1px solid #e5e7eb; border-radius:8px; text-align:center; }
    </style>
</head>
<body>
    <?php
    $page_title = 'Account Security';
    $show_year_selector = false;
    include __DIR__ . '/../partials/top_header.php';
    ?>
    <div class="dashboard-layout">
        <?php if ($type === 'parish'): ?>
            <?php include __DIR__ . '/../partials/sidebar_parish.php'; ?>
        <?php else: ?>
            <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>
        <?php endif; ?>
        <main class="main-content">
            <div class="content-area security-page">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
                    <a href="<?php echo htmlspecialchars($backLink); ?>" class="btn btn-outline-secondary btn-sm"><i class="fa fa-arrow-left"></i> My Account</a>
                    <span style="color:#6b7280;font-size:13px;"><?php echo htmlspecialchars(systemFullName()); ?></span>
                </div>

                <?php if ($message !== ''): ?>
                    <div class="alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($recoveryCodes !== []): ?>
                    <section class="security-card">
                        <div class="security-card-head">
                            <div class="icon"><i class="fa fa-key"></i></div>
                            <div>
                                <h2>Your New Recovery Codes</h2>
                                <p>Shown only once. Store them somewhere safe.</p>
                            </div>
                        </div>
                        <div class="security-card-body">
                            <div class="alert alert-warning">Each code can be used once to sign in if you lose your authenticator device. These codes cannot be displayed again.</div>
                            <ul class="recovery-list">
                                <?php foreach ($recoveryCodes as $code): ?>
                                    <li><?php echo htmlspecialchars($code); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="copyCodes">Copy Codes</button>
                        </div>
                    </section>
                <?php endif; ?>

                <section class="security-card">
                    <div class="security-card-head">
                        <div class="icon"><i class="fa fa-shield-halved"></i></div>
                        <div>
                            <h2>Two-Factor Authentication</h2>
                            <p>Protect your account with a TOTP authenticator app.</p>
                        </div>
                    </div>
                    <div class="security-card-body">
                        <p>Status:
                            <?php if ($status['enabled']): ?>
                                <span class="badge bg-success">Enabled</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Disabled</span>
                            <?php endif; ?>
                        </p>
                        <?php if ($status['enabled']): ?>
                            <p class="text-muted small">Activated on <?php echo htmlspecialchars($confirmedAt !== '' ? $confirmedAt : '—'); ?> &middot; <?php echo (int)$status['remaining_recovery_codes']; ?> unused recovery code(s) remaining.</p>
                        <?php else: ?>
                            <p>Add a second step to sign-in using Google Authenticator, Microsoft Authenticator, Authy, or another TOTP app.</p>
                            <a href="2fa_setup.php" class="btn btn-success">
                                <i class="fa <?php echo $setupPending ? 'fa-arrow-right' : 'fa-qrcode'; ?>"></i>
                                <?php echo $setupPending ? 'Continue 2FA Setup' : 'Enable Two-Factor Authentication'; ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </section>

                <?php if ($status['enabled']): ?>
                    <section class="security-card">
                        <div class="security-card-head">
                            <div class="icon"><i class="fa fa-key"></i></div>
                            <div>
                                <h2>Recovery Codes</h2>
                                <p>Generate a fresh set of one-time backup codes.</p>
                            </div>
                        </div>
                        <div class="security-card-body">
                            <form method="POST">
                                <?php echo Csrf::field(); ?>
                                <input type="hidden" name="action" value="regenerate">
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label class="form-label" for="regen_password">Current Password</label>
                                        <input type="password" id="regen_password" name="password" class="form-control" autocomplete="current-password" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="regen_code">Authenticator Code</label>
                                        <input type="text" id="regen_code" name="code" class="form-control" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" required>
                                    </div>
                                </div>
                                <p class="text-muted small mt-2 mb-3">Regenerating invalidates all previously issued recovery codes.</p>
                                <button type="submit" class="btn btn-success"><i class="fa fa-rotate"></i> Regenerate Recovery Codes</button>
                            </form>
                        </div>
                    </section>

                    <section class="security-card">
                        <div class="security-card-head">
                            <div class="icon"><i class="fa fa-circle-xmark"></i></div>
                            <div>
                                <h2>Disable Two-Factor Authentication</h2>
                                <p>Confirm your password and an authenticator code to turn off 2FA.</p>
                            </div>
                        </div>
                        <div class="security-card-body">
                            <form method="POST">
                                <?php echo Csrf::field(); ?>
                                <input type="hidden" name="action" value="disable">
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label class="form-label" for="disable_password">Current Password</label>
                                        <input type="password" id="disable_password" name="password" class="form-control" autocomplete="current-password" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="disable_code">Authenticator Code</label>
                                        <input type="text" id="disable_code" name="code" class="form-control" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" required>
                                    </div>
                                </div>
                                <p class="text-muted small mt-2 mb-3">Disabling 2FA deletes your secret and all recovery codes.</p>
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Disable two-factor authentication?');"><i class="fa fa-trash"></i> Disable 2FA</button>
                            </form>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script>
        document.getElementById('copyCodes')?.addEventListener('click', function () {
            var text = Array.from(document.querySelectorAll('.recovery-list li')).map(function (li) {
                return li.textContent.trim();
            }).join('\n');
            navigator.clipboard?.writeText(text);
            this.textContent = 'Copied';
        });
    </script>
    <script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
</body>
</html>
