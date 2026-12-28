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

$svc = tfa_service();
$controller = new TwoFactorController($svc);
$type = $identity['user_type'];
$userId = $identity['user_id'];
$error = '';
$recoveryCodes = [];

if ($controller->status($type, $userId)['enabled']) {
    header('Location: 2fa_settings.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['action'] ?? '');

    if (!tfa_configured()) {
        $error = 'Two-factor encryption key is not configured on this server. Contact an administrator.';
    } elseif ($action === 'start') {
        $controller->beginSetup($type, $userId, $identity['username']);
        header('Location: 2fa_setup.php');
        exit();
    } elseif ($action === 'confirm') {
        $code = trim((string)($_POST['code'] ?? ''));
        if (!preg_match('/^\d{6}$/', $code)) {
            $error = 'Enter the 6-digit code from your authenticator app.';
        } else {
            $result = $controller->confirmSetup($type, $userId, $code);
            if ($result['ok']) {
                $recoveryCodes = (array)($result['recovery_codes'] ?? []);
            } else {
                $error = (string)$result['message'];
            }
        }
    }
}

$setup = ($error === '' && $recoveryCodes === [] && tfa_configured())
    ? $svc->pendingSetup($type, $userId, $identity['username'])
    : null;
$qr = $setup !== null ? $controller->qrDataUri($setup['uri']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Up Two-Factor Authentication | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    <style>
        .setup-page { max-width: 720px; margin: 0 auto; }
        .setup-card { background:#fff; border:1px solid #e5e7eb; border-radius:16px; box-shadow:0 1px 3px rgba(0,0,0,0.06); overflow:hidden; }
        .setup-card-head { padding:16px 24px; border-bottom:1px solid #eef2ee; background:#f8faf8; }
        .setup-card-head h1 { color:#1b5e20; font-size:20px; font-weight:800; margin:0; }
        .setup-card-head p { color:#6b7280; font-size:13px; margin:4px 0 0; }
        .setup-card-body { padding:24px; }
        .qr-box { text-align:center; padding:16px; border:1px solid #e5e7eb; border-radius:12px; background:#f8fafc; }
        .qr-box img { width:200px; height:200px; }
        .secret-key { font-family:monospace; font-size:16px; letter-spacing:1px; word-break:break-all; padding:10px 12px; background:#f3f4f6; border-radius:8px; display:block; }
        .recovery-list { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:8px; padding:0; list-style:none; margin:16px 0; }
        .recovery-list li { font-family:monospace; font-size:15px; padding:10px; background:#f8fafc; border:1px solid #e5e7eb; border-radius:8px; text-align:center; }
        .code-input { max-width:240px; font-size:20px !important; letter-spacing:6px; text-align:center; }
    </style>
</head>
<body>
    <?php
    $page_title = 'Two-Factor Setup';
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
            <div class="content-area setup-page">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
                    <a href="2fa_settings.php" class="btn btn-outline-secondary btn-sm"><i class="fa fa-arrow-left"></i> Security Settings</a>
                    <span style="color:#6b7280;font-size:13px;"><?php echo htmlspecialchars(systemFullName()); ?></span>
                </div>
                <?php if ($error !== ''): ?>
                    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($recoveryCodes !== []): ?>
                    <section class="setup-card">
                        <div class="setup-card-head">
                            <h1><i class="fa fa-shield-halved"></i> Two-Factor Authentication Enabled</h1>
                            <p>Save these backup recovery codes now. They are shown only once.</p>
                        </div>
                        <div class="setup-card-body">
                            <div class="alert alert-warning">Store these codes in a safe place. Each code can be used once if you lose access to your authenticator app. They cannot be shown again.</div>
                            <ul class="recovery-list">
                                <?php foreach ($recoveryCodes as $code): ?>
                                    <li><?php echo htmlspecialchars($code); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="2fa_settings.php" class="btn btn-success">Go to Security Settings</a>
                        </div>
                    </section>
                <?php elseif ($setup === null): ?>
                    <section class="setup-card">
                        <div class="setup-card-head">
                            <h1><i class="fa fa-shield-halved"></i> Set Up Two-Factor Authentication</h1>
                            <p>Add an extra layer of security to your account using Google Authenticator or any TOTP app.</p>
                        </div>
                        <div class="setup-card-body">
                            <p>We will generate a secret key and a QR code for you to scan. Two-factor authentication is not active until you verify a 6-digit code from your app.</p>
                            <form method="POST">
                                <?php echo Csrf::field(); ?>
                                <input type="hidden" name="action" value="start">
                                <button type="submit" class="btn btn-success"><i class="fa fa-qrcode"></i> Generate Secret &amp; QR Code</button>
                                <a href="2fa_settings.php" class="btn btn-secondary">Back</a>
                            </form>
                        </div>
                    </section>
                <?php else: ?>
                    <section class="setup-card">
                        <div class="setup-card-head">
                            <h1><i class="fa fa-qrcode"></i> Scan the QR Code</h1>
                            <p>Use Google Authenticator, Microsoft Authenticator, Authy, or another TOTP app.</p>
                        </div>
                        <div class="setup-card-body">
                            <div class="row g-4">
                                <div class="col-md-5">
                                    <div class="qr-box">
                                        <img src="<?php echo htmlspecialchars($qr); ?>" alt="TOTP setup QR code">
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <p><strong>1.</strong> Scan the QR code with your authenticator app, or enter the secret key manually.</p>
                                    <label class="form-label fw-semibold">Manual Setup Key</label>
                                    <code class="secret-key"><?php echo htmlspecialchars($setup['secret']); ?></code>
                                    <p class="text-muted small mt-2">Issuer: <?php echo htmlspecialchars((string)$svc->config()['issuer']); ?> &middot; Account: <?php echo htmlspecialchars($identity['username']); ?> &middot; 30-second period, 6 digits.</p>
                                </div>
                            </div>
                            <hr>
                            <p><strong>2.</strong> Enter the 6-digit code shown in your app to activate two-factor authentication.</p>
                            <form method="POST" class="mt-3">
                                <?php echo Csrf::field(); ?>
                                <input type="hidden" name="action" value="confirm">
                                <label for="otp" class="form-label fw-semibold">Verification Code</label>
                                <input type="text" id="otp" name="code" class="form-control code-input"
                                       inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                                       autocomplete="one-time-code" placeholder="000000" required>
                                <div class="mt-3">
                                    <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> Verify &amp; Enable</button>
                                    <a href="2fa_settings.php" class="btn btn-secondary">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
</body>
</html>
