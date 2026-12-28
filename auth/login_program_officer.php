<?php
require '../config/session.php';
require '../config/db.php';
require_once __DIR__ . '/../app/2fa/Csrf.php';
require_once __DIR__ . '/../app/2fa/bootstrap.php';

use App\TwoFactor\Csrf;

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    Csrf::requireValid();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));

    $sql = "SELECT * FROM program_officers WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION = ['_last_regenerated' => time()];
            $challenge = tfa_begin_login($user, 'program_officer', '../program_officer/dashboard.php');
            if ($challenge !== null) {
                header("Location: " . $challenge);
                exit();
            }
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'] ?? '';
            $_SESSION['user_type'] = 'program_officer';
            $_SESSION['program_officer'] = $user['username'];
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_role'] = $user['role'] ?? 'officer';
            if ($_SESSION['user_role'] === 'officer' && !empty($user['brand_id'])) {
                setCurrentBrandId((int)$user['brand_id']);
            }
            header("Location: ../program_officer/dashboard.php");
            exit();
        }
    }

    if ($error === '') {
        $error = "Invalid credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Program Officer Login | <?php echo htmlspecialchars(systemName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link rel="stylesheet" href="../styles/style.css?v=3">
    <?php echo systemThemeCss(); ?>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-header">
            <img src="../<?php echo htmlspecialchars(systemLogoPath()); ?>" alt="<?php echo htmlspecialchars(systemLogoAlt()); ?>" class="logo">
            <h1>Providence</h1>
            <p>Providence Scholarship System</p>
        </div>
        <div class="login-body">
            <?php if ($error !== ''): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <?php echo Csrf::field(); ?>
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <input type="text" id="username" name="username" placeholder="Username" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" placeholder="Password" required>
                    </div>
                </div>
                <button type="submit" class="btn-login">Sign In</button>
            </form>
            <div class="footer-text"><?php echo systemFooter(); ?></div>
        </div>
    </div>
</body>
</html>
