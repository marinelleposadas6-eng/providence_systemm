<?php
require '../config/session.php';
require '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));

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
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = trim((string)($user['full_name'] ?? '')) !== ''
                ? $user['full_name']
                : ($user['parish_name'] ?? '');
            header("Location: ../parish/dashboard.php");
            exit();
        }
    }

    $error = "Invalid parish credentials. Please try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parish Portal | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link rel="stylesheet" href="../styles/style.css?v=3">
    <?php echo systemThemeCss(); ?>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-header">
            <img src="../<?php echo htmlspecialchars(systemLogoPath()); ?>" alt="<?php echo htmlspecialchars(systemLogoAlt()); ?>" class="logo">
            <h1>Parish</h1>
            <p>Access scholar records for your assigned parish only.</p>
            <span class="portal-badge">Parish User Access</span>
        </div>
        <div class="login-body">
            <?php if (isset($_GET['logout']) && $_GET['logout'] == 'success'): ?>
                <div class="alert-success">Logged out successfully.</div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <input type="text" id="username" name="username" placeholder="Enter your parish username" required autocomplete="username">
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

            <div class="footer-text">
                <?php echo systemFooter(); ?>
            </div>
        </div>
    </div>
</body>
</html>