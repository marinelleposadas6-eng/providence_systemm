<?php
require '../config/session.php';
require '../config/db.php';
require '../config/email_login.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));

    // Check program officers table
    $program_officer_password_valid = false;
    $sql = "SELECT * FROM program_officers WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $program_officer_password_valid = true;
            $challenge = beginProgramOfficerEmailLogin($user, 'common');
            if ($challenge['success']) {
                header("Location: verify_email.php");
                exit();
            }
            $error = $challenge['message'];
        }
    }

    // If not a program officer, check parish users table
    if (!$program_officer_password_valid) {
        $stmt = $conn->prepare("SELECT * FROM parish_users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows == 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['parish_user'] = $user['username'];
                $_SESSION['parish_name'] = $user['parish_name'];
                $_SESSION['user_type'] = 'parish';
                $_SESSION['username'] = $username;
                if (isset($user['full_name'])) {
                    $_SESSION['full_name'] = $user['full_name'];
                }
                header("Location: ../dashboard.php");
                exit();
            }
        }
    }

    if ($error === '') {
        $error = "Invalid credentials. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link rel="stylesheet" href="../styles/style.css?v=3">
    <?php echo systemThemeCss(); ?>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-header">
            <img src="../<?php echo htmlspecialchars(systemLogoPath()); ?>" alt="<?php echo htmlspecialchars(systemLogoAlt()); ?>" class="logo">
            <h1>Login</h1>
            <p><?php echo htmlspecialchars(systemFullName()); ?></p>
        </div>
        <div class="login-body">
            <?php if (isset($_GET['logout']) && $_GET['logout'] == 'success'): ?>
                <div class="alert-success">You have been logged out successfully.</div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <input type="text" id="username" name="username" placeholder="Enter your username" required autocomplete="username">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                    </div>
                </div>
                
<button type="submit" class="btn-login">Sign In</button>
            </form>

            <div class="portal-divider"><span>Parish Access</span></div>
            <a href="login_parish.php" class="parish-portal-link">Access Parish Portal</a>

            <div class="footer-text">
                <?php echo systemFooter(); ?>
            </div>
        </div>
    </div>
</body>
</html>
