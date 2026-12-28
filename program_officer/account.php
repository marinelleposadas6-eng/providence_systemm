<?php
require '../config/session.php';
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'program_officer') {
    header("Location: ../auth/login_program_officer.php");
    exit();
}

require '../config/db.php';

$message = '';
$error = '';
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Resolve the id of the signed-in program officer (admins, officers, finance).
if (!function_exists('currentOfficerId')) {
    function currentOfficerId($conn) {
        $uid = (int)($_SESSION['user_id'] ?? 0);
        if ($uid > 0) {
            return $uid;
        }
        $un = (string)($_SESSION['username'] ?? '');
        if ($un === '') {
            return 0;
        }
        $lu = $conn->prepare("SELECT id FROM program_officers WHERE username = ? LIMIT 1");
        $lu->bind_param("s", $un);
        $lu->execute();
        $lr = $lu->get_result();
        $lw = $lr ? $lr->fetch_assoc() : null;
        $lu->close();
        return $lw ? (int)$lw['id'] : 0;
    }
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Update own profile photo
    if (isset($_POST['save_profile_photo'])) {
        $uid = currentOfficerId($conn);

        if ($uid <= 0) {
            $error = 'Could not identify your account.';
        } elseif (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] != 0) {
            $error = 'Please choose an image to upload.';
        } else {
            $file = $_FILES['profile_photo'];
            $allowed = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
            if (!in_array($file['type'], $allowed, true)) {
                $error = 'Photo must be a PNG, JPG, GIF, or WEBP image.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = 'Photo image must be 2MB or smaller.';
            } else {
                $ext = 'png';
                if ($file['type'] === 'image/jpeg') $ext = 'jpg';
                elseif ($file['type'] === 'image/gif') $ext = 'gif';
                elseif ($file['type'] === 'image/webp') $ext = 'webp';
                $dir = __DIR__ . '/../uploads/profiles/';
                if (!is_dir($dir)) { mkdir($dir, 0777, true); }
                $filename = 'officer_' . $uid . '.' . $ext;
                $dest = $dir . $filename;
                $old_pic = '';
                $cur = $conn->prepare("SELECT profile_pic FROM program_officers WHERE id = ? LIMIT 1");
                if ($cur) {
                    $cur->bind_param("i", $uid);
                    $cur->execute();
                    $cr = $cur->get_result();
                    $cw = $cr ? $cr->fetch_assoc() : null;
                    $cur->close();
                    if ($cw && strpos((string)($cw['profile_pic'] ?? ''), 'uploads/profiles/') === 0) {
                        $old_pic = __DIR__ . '/../' . $cw['profile_pic'];
                    }
                }
                if (move_uploaded_file($file['tmp_name'], $dest) || copy($file['tmp_name'], $dest)) {
                    $path = 'uploads/profiles/' . $filename;
                    $up = $conn->prepare("UPDATE program_officers SET profile_pic = ? WHERE id = ?");
                    $up->bind_param("si", $path, $uid);
                    $up->execute();
                    $up->close();
                    if ($old_pic !== '' && $old_pic !== __DIR__ . '/../' . $path && file_exists($old_pic)) {
                        @unlink($old_pic);
                    }
                    header("Location: account.php?year=$selected_year&msg=photo_saved");
                    exit();

                } else {
                    $error = 'Failed to upload photo.';
                }
            }
        }
    }

    // Remove own profile photo
    if (isset($_POST['remove_profile_photo'])) {
        $uid = currentOfficerId($conn);
        if ($uid > 0) {
            $cur = $conn->prepare("SELECT profile_pic FROM program_officers WHERE id = ? LIMIT 1");
            $cur->bind_param("i", $uid);
            $cur->execute();
            $cr = $cur->get_result();
            $cw = $cr ? $cr->fetch_assoc() : null;
            $cur->close();
            if ($cw && !empty($cw['profile_pic']) && strpos($cw['profile_pic'], 'uploads/profiles/') === 0) {
                $old = __DIR__ . '/../' . $cw['profile_pic'];
                if (file_exists($old)) { @unlink($old); }
            }
            $up = $conn->prepare("UPDATE program_officers SET profile_pic = NULL WHERE id = ?");
            $up->bind_param("i", $uid);
            $up->execute();
            $up->close();
        }
        header("Location: account.php?year=$selected_year&msg=photo_removed");
        exit();

    }

    // Update own display name
    if (isset($_POST['save_display_name'])) {
        $uid = currentOfficerId($conn);
        $new_name = trim($_POST['display_name'] ?? '');
        if ($uid <= 0) {
            $error = 'Could not identify your account.';
        } elseif ($new_name === '') {
            $error = 'Display name cannot be empty.';
        } elseif (mb_strlen($new_name) > 100) {
            $error = 'Display name must be 100 characters or fewer.';
        } else {
            $stmt = $conn->prepare("UPDATE program_officers SET full_name = ? WHERE id = ?");
            $stmt->bind_param("si", $new_name, $uid);
            $stmt->execute();
            $stmt->close();
            $_SESSION['full_name'] = $new_name;
            header("Location: account.php?year=$selected_year&msg=name_saved");
            exit();
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'photo_saved') $message = 'Profile photo updated!';
    if ($_GET['msg'] == 'photo_removed') $message = 'Profile photo removed.';
    if ($_GET['msg'] == 'name_saved') $message = 'Display name updated!';
}
if (isset($_GET['error'])) {
    $error = $_GET['error'];
}

$my_avatar = currentUserAvatarPath();
$my_has_photo = (strpos($my_avatar, 'uploads/profiles/') === 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    <style>
        .settings-page { max-width: 880px; }
        .settings-page-head { margin-bottom: 22px; }
        .settings-page-head h1 { color: #1b5e20; font-size: 22px; font-weight: 800; letter-spacing: -0.4px; margin: 0 0 4px; }
        .settings-page-head p { color: #6b7280; font-size: 13px; margin: 0; }

        .settings-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); margin-bottom: 20px; padding: 0; overflow: hidden; }
        .settings-card-head { display: flex; align-items: center; gap: 14px; padding: 16px 24px; border-bottom: 1px solid #eef2ee; background: #f8faf8; }
        .settings-card-head .settings-card-icon { width: 40px; height: 40px; border-radius: 10px; background: #e8f5e9; color: #1b5e20; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
        .settings-card-head h2 { color: #1b5e20; font-size: 16px; font-weight: 700; letter-spacing: -0.3px; margin: 0; }
        .settings-card-head p { color: #6b7280; font-size: 12.5px; margin: 2px 0 0; line-height: 1.4; }
        .settings-card-body { padding: 24px; }

        .settings-panel { max-width: 680px; }
        .settings-panel label { display: block; margin-bottom: 6px; color: #374151; font-size: 13px; font-weight: 600; }
        .settings-panel input[type="text"] {
            width: 100%; padding: 10px 14px; border: 1.5px solid #d1d5db; border-radius: 10px;
            font-size: 14px; background: #ffffff; color: #1f2937; outline: none; transition: all 0.2s ease; font-family: inherit;
        }
        .settings-panel input:focus {
            border-color: var(--accent); background: #ffffff; box-shadow: 0 0 0 3px var(--accent-soft);
        }
        .settings-panel .hint { color: #6b7280; font-size: 12px; margin-top: 4px; }

        .settings-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 0 18px; margin-bottom: 6px; }
        .settings-form-grid .form-group { margin-bottom: 18px; }
        .settings-form-grid .form-actions { display: flex; justify-content: flex-start; gap: 10px; margin: 0; padding: 0; border-top: none; align-self: center; flex-wrap: wrap; }
        .current-logo { margin: 12px 0; padding: 16px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; display: flex; align-items: center; gap: 16px; }
        .current-logo img { width: 64px; height: 64px; border-radius: 12px; object-fit: cover; background: white; padding: 4px; }
        .section-divider { border-top: 1px solid #e5e7eb; margin: 24px 0; }
    </style>
    </head>
<body>
    <?php $page_title = 'My Account'; $show_year_selector = false; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>

        <main class="main-content">

            <div class="content-area settings-page">
                <?php if ($message): ?>
                    <div class="alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="settings-page-head">
                    <h1>My Account</h1>
                    <p>Update the name and photo shown in the sidebar account area.</p>
                </div>

                <section class="settings-panel settings-card">
                    <header class="settings-card-head">
                        <div class="settings-card-icon"><i class="fa fa-user-circle"></i></div>
                        <div>
                            <h2>My Profile</h2>
                            <p>Update the name and photo shown in the sidebar account area.</p>
                        </div>
                    </header>
                    <div class="settings-card-body">
                        <div class="current-logo">
                            <img src="../<?php echo htmlspecialchars($my_avatar); ?>?t=<?php echo time(); ?>" alt="Profile">
                            <div>
                                <p style="color:#1f2937;font-size:13px;"><?php echo htmlspecialchars(currentUserDisplayName()); ?></p>
                                <p style="color:#6b7280;font-size:12px;">@<?php echo htmlspecialchars(currentUsername()); ?></p>
                            </div>
                        </div>
                        <form method="POST">
                            <div class="settings-form-grid">
                                <div class="form-group">
                                    <label>Display Name</label>
                                    <input type="text" name="display_name" maxlength="100" value="<?php echo htmlspecialchars(currentUserDisplayName()); ?>" placeholder="e.g. Juan Dela Cruz">
                                    <p class="hint">Shown in the sidebar account area.</p>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" name="save_display_name" class="btn btn-success">Save Name</button>
                                </div>
                            </div>
                        </form>
                        <form method="POST" enctype="multipart/form-data">
                            <div class="settings-form-grid">
                                <div class="form-group">
                                    <label>Choose photo</label>
                                    <input type="file" name="profile_photo" accept=".png,.jpg,.jpeg,.gif,.webp" required>
                                    <p class="hint">PNG/JPG/GIF/WEBP, up to 2MB. Square images look best.</p>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" name="save_profile_photo" class="btn btn-success">Save Photo</button>
                                    <?php if ($my_has_photo): ?>
                                    <button type="submit" name="remove_profile_photo" class="btn btn-secondary" formnovalidate onclick="return confirm('Remove your profile photo?');">Remove Photo</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                </section>

                <section class="settings-panel settings-card">
                    <header class="settings-card-head">
                        <div class="settings-card-icon"><i class="fa fa-shield-halved"></i></div>
                        <div>
                            <h2>Two-Factor Authentication</h2>
                            <p>Add an authenticator app and manage recovery codes for your account.</p>
                        </div>
                    </header>
                    <div class="settings-card-body">
                        <a href="../auth/2fa_settings.php" class="btn btn-success"><i class="fa fa-shield-halved"></i> Manage 2FA</a>
                    </div>
                </section>
            </div>
        </main>
    </div>
<script>
    (function () {
        function closeSidebar() {
            document.body.classList.remove('sidebar-open');
        }
        var links = document.querySelectorAll('.sidebar nav ul li[onclick]:not(.has-submenu)');
        for (var i = 0; i < links.length; i++) {
            links[i].addEventListener('click', closeSidebar);
        }
    })();
    </script>
    <script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
</body>
</html>
