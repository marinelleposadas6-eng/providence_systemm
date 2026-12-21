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
$current_brand_id = getCurrentBrandId();
$is_admin = (($_SESSION['user_role'] ?? 'officer') === 'admin');
$is_finance = function_exists('isFinanceOfficer') && isFinanceOfficer();

// Profile editing lives in account.php; finance officers manage nothing on this page.
if ($is_finance) {
    header("Location: account.php?year=$selected_year");
    exit();
}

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

    // Switch brand
    if (isset($_POST['switch_brand'])) {
        $switch_id = (int)$_POST['brand_id'];
        if ($switch_id > 0) {
            setCurrentBrandId($switch_id);
            header("Location: system_settings.php?year=$selected_year&msg=switched");
            exit();

        }
    }

    // Create new brand
    if (isset($_POST['create_brand'])) {
        $new_name = trim($_POST['new_brand_name'] ?? '');
        if ($new_name === '') {
            $error = 'Brand name is required.';
        } else {
            $new_tagline = trim($_POST['new_brand_tagline'] ?? '');
            $new_color = trim($_POST['new_brand_color'] ?? '#1b5e20');
            if (!preg_match('/^#([0-9a-fA-F]{6})$/', $new_color)) $new_color = '#1b5e20';
            $new_id = createBrand($conn, $new_name, $new_tagline, $new_color);
            if ($new_id > 0) {
                setCurrentBrandId($new_id);
                header("Location: system_settings.php?year=$selected_year&msg=created");
                exit();

            } else {
                $error = 'Failed to create brand.';
            }
        }
    }

    // Delete brand
    if (isset($_POST['delete_brand'])) {
        $del_id = (int)$_POST['delete_brand'];
        $brands = getAllBrands($conn);
        if (count($brands) <= 1) {
            $error = 'Cannot delete the only brand. Create a new one first.';
        } elseif ($del_id > 0) {
            $del_brand = getBrandById($conn, $del_id);
            if ($del_brand && strpos($del_brand['logo_path'] ?? '', 'uploads/brands/') === 0) {
                $del_file = __DIR__ . '/../' . $del_brand['logo_path'];
                if (file_exists($del_file)) @unlink($del_file);
            }
            deleteBrand($conn, $del_id);
            if ($current_brand_id == $del_id) {
                $remaining = getAllBrands($conn);
                if (!empty($remaining)) setCurrentBrandId($remaining[0]['id']);
            }
            header("Location: system_settings.php?year=$selected_year&msg=deleted_brand");
            exit();

        }
    }

    // Save/update current brand settings
    if (isset($_POST['save_settings'])) {
        $system_name = trim($_POST['system_name'] ?? '');
        $system_tagline = trim($_POST['system_tagline'] ?? '');
        $footer_text = trim($_POST['footer_text'] ?? '');
        $primary_color = trim($_POST['primary_color'] ?? '');

        if ($system_name === '') {
            $error = 'System name is required.';
        } else {
            $color = preg_match('/^#([0-9a-fA-F]{6})$/', $primary_color) ? strtolower($primary_color) : systemThemeColor();
            $logo = systemLogoPath();
            updateBrand($conn, $current_brand_id, $system_name, $system_tagline, $color, $logo);
            saveSetting($conn, 'footer_text', $footer_text);

            $year_start = (int)($_POST['academic_year_start'] ?? 0);
            $year_end   = (int)($_POST['academic_year_end'] ?? 0);
            if ($year_start > 0 && ($year_start < 2000 || $year_start > 2100)) {
                $error = 'Academic year start must be between 2000 and 2100.';
            } elseif ($year_end > 0 && ($year_end < 2000 || $year_end > 2100)) {
                $error = 'Academic year end must be between 2000 and 2100.';
            } elseif ($year_start > 0 && $year_end > 0 && $year_end < $year_start) {
                $error = 'Academic year end must be on or after the start year.';
            } else {
                saveSetting($conn, 'academic_year_start', $year_start > 0 ? (string)$year_start : '');
                saveSetting($conn, 'academic_year_end', $year_end > 0 ? (string)$year_end : '');
            }
        }

        if (!$error && isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
            $file = $_FILES['logo'];
            $allowed = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
            if (!in_array($file['type'], $allowed, true)) {
                $error = 'Logo must be a PNG, JPG, GIF, or WEBP image.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = 'Logo image must be 2MB or smaller.';
            } else {
                $ext = 'png';
                if (in_array($file['type'], ['image/jpeg'])) $ext = 'jpg';
                elseif (in_array($file['type'], ['image/gif'])) $ext = 'gif';
                elseif (in_array($file['type'], ['image/webp'])) $ext = 'webp';
                $filename = 'logo_brand_' . $current_brand_id . '.' . $ext;
                $dest = __DIR__ . '/../uploads/brands/' . $filename;
                if (!is_dir(__DIR__ . '/../uploads/brands/')) {
                    mkdir(__DIR__ . '/../uploads/brands/', 0777, true);
                }
                if (move_uploaded_file($file['tmp_name'], $dest) || copy($file['tmp_name'], $dest)) {
                    $new_logo = 'uploads/brands/' . $filename;
                    updateBrand($conn, $current_brand_id, $system_name, $system_tagline, $color, $new_logo);
                } else {
                    $error = 'Failed to upload logo.';
                }
            }
        }

        if (!$error && isset($_POST['reset_logo'])) {
            $brand_info = getBrandById($conn, $current_brand_id);
            $old_logo = $brand_info ? $brand_info['logo_path'] : '';
            if ($old_logo && strpos($old_logo, 'uploads/brands/') === 0) {
                $old_file = __DIR__ . '/../' . $old_logo;
                if (file_exists($old_file)) @unlink($old_file);
            }
            $default_logo = 'images/logo.png';
            updateBrand($conn, $current_brand_id, $system_name, $system_tagline, $color, $default_logo);
        }

        if (!$error) {
            header("Location: dashboard.php?year=$selected_year&msg=saved");
            exit();

        }
    }

    // Add user (admin only)
    if ($is_admin && isset($_POST['add_user'])) {
        $uname = trim($_POST['new_username'] ?? '');
        $pword = trim($_POST['new_password'] ?? '');
        $fname = trim($_POST['new_full_name'] ?? '');
        $role = $_POST['new_role'] ?? 'officer';
        $ubrand = (int)($_POST['new_user_brand_id'] ?? 0);

        if ($uname === '' || $pword === '') {
            $error = 'Username and password are required.';
        } elseif (strlen($pword) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $chk = $conn->prepare("SELECT id FROM program_officers WHERE username = ?");
            $chk->bind_param("s", $uname);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) {
                $error = 'Username already exists.';
            }
            $chk->close();
            if (!$error) {
                $hashed = password_hash($pword, PASSWORD_DEFAULT);
                $brand_val = ($role === 'officer' && $ubrand > 0) ? $ubrand : null;
                $stmt = $conn->prepare("INSERT INTO program_officers (username, password, full_name, role, brand_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssi", $uname, $hashed, $fname, $role, $brand_val);
                if ($stmt->execute()) {
                    header("Location: system_settings.php?year=$selected_year&msg=user_added");
                    exit();

                } else {
                    $error = 'Failed to add user.';
                }
                $stmt->close();
            }
        }
    }

    // Update user role/brand (admin only)
    if ($is_admin && isset($_POST['update_user'])) {
        $uid = (int)$_POST['user_id'];
        $new_role = $_POST['edit_role'] ?? 'officer';
        $new_brand = (int)($_POST['edit_brand_id'] ?? 0);
        $brand_val = ($new_role === 'officer' && $new_brand > 0) ? $new_brand : null;
        $stmt = $conn->prepare("UPDATE program_officers SET role=?, brand_id=? WHERE id=?");
        $stmt->bind_param("sii", $new_role, $brand_val, $uid);
        $stmt->execute();
        $stmt->close();
        header("Location: system_settings.php?year=$selected_year&msg=user_updated");
        exit();

    }

    // Delete user (admin only)
    if ($is_admin && isset($_POST['delete_user'])) {
        $uid = (int)$_POST['delete_user'];
        $uname = $_SESSION['username'] ?? '';
        $chk = $conn->prepare("SELECT username FROM program_officers WHERE id = ?");
        $chk->bind_param("i", $uid);
        $chk->execute();
        $res = $chk->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $chk->close();
        if ($row && $row['username'] === $uname) {
            $error = 'You cannot delete your own account.';
        } else {
            $stmt = $conn->prepare("DELETE FROM program_officers WHERE id=?");
            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $stmt->close();
            header("Location: system_settings.php?year=$selected_year&msg=user_deleted");
            exit();

        }
    }

    // Profile (name + photo) editing now lives in account.php.
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'saved') $message = 'System settings saved successfully!';
    if ($_GET['msg'] == 'switched') $message = 'Switched brand successfully!';
    if ($_GET['msg'] == 'created') $message = 'New brand created and activated!';
    if ($_GET['msg'] == 'deleted_brand') $message = 'Brand deleted successfully.';
    if ($_GET['msg'] == 'user_added') $message = 'User added successfully!';
    if ($_GET['msg'] == 'user_updated') $message = 'User updated successfully!';
    if ($_GET['msg'] == 'user_deleted') $message = 'User deleted successfully.';
}

$all_brands = getAllBrands($conn);
$current_brand = getBrandById($conn, $current_brand_id);

// Get all officers for user management
$officers_res = $conn->query("SELECT id, username, full_name, role, brand_id FROM program_officers ORDER BY role DESC, username ASC");
$officers_list = [];
if ($officers_res) { while ($row = $officers_res->fetch_assoc()) $officers_list[] = $row; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings | Program Officer</title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    <style>
        .settings-panel { max-width: 680px; }
        .settings-panel .form-group { margin-bottom: 18px; }
        .settings-panel label { display: block; margin-bottom: 6px; color: #374151; font-size: 13px; font-weight: 600; }
        .settings-panel input[type="text"], .settings-panel input[type="password"], .settings-panel input[type="number"], .settings-panel input[type="color"], .settings-panel select {
            width: 100%; padding: 10px 14px; border: 1.5px solid #d1d5db; border-radius: 10px;
            font-size: 14px; background: #ffffff; color: #1f2937; outline: none; transition: all 0.2s ease; font-family: inherit;
        }
        .settings-panel input:focus, .settings-panel select:focus {
            border-color: var(--accent); background: #ffffff; box-shadow: 0 0 0 3px var(--accent-soft);
        }
        .settings-panel input[type="color"] { height: 44px; padding: 4px; cursor: pointer; }
        .settings-panel .hint { color: #6b7280; font-size: 12px; margin-top: 4px; }
        .settings-panel .current-logo { margin: 12px 0; padding: 16px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; display: flex; align-items: center; gap: 16px; }
        .settings-panel .current-logo img { width: 64px; height: 64px; border-radius: 12px; object-fit: cover; background: white; padding: 4px; }

        .settings-page { max-width: 880px; }
        .settings-page-head { margin-bottom: 22px; }
        .settings-page-head h1 { color: #1b5e20; font-size: 22px; font-weight: 800; letter-spacing: -0.4px; margin: 0 0 4px; }
        .settings-page-head p { color: #6b7280; font-size: 13px; margin: 0; }

        .settings-card { max-width: none; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); margin-bottom: 20px; padding: 0; overflow: hidden; }
        .settings-card-head { display: flex; align-items: center; gap: 14px; padding: 16px 24px; border-bottom: 1px solid #eef2ee; background: #f8faf8; }
        .settings-card-head .settings-card-icon { width: 40px; height: 40px; border-radius: 10px; background: #e8f5e9; color: #1b5e20; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
        .settings-card-head h2 { color: #1b5e20; font-size: 16px; font-weight: 700; letter-spacing: -0.3px; margin: 0; }
        .settings-card-head p { color: #6b7280; font-size: 12.5px; margin: 2px 0 0; line-height: 1.4; }
        .settings-card-body { padding: 24px; }
        .settings-card-body .current-logo { margin-top: 0; }
        .settings-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 0 18px; }
        .settings-form-grid .form-group.full { grid-column: 1 / -1; }
        .brand-card { background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; transition: all 0.2s ease; }
        .brand-card:hover { background: #f1f5f9; }
        .brand-card.active { border-color: #1b5e20; background: #e8f5e9; box-shadow: 0 0 0 1px rgba(27,94,32,0.15); }
        .brand-card .brand-info h3 { color: #1f2937; margin: 0 0 2px; font-size: 15px; font-weight: 600; }
        .brand-card .brand-info p { color: #6b7280; margin: 0; font-size: 12px; }
        .brand-card .brand-info .color-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; vertical-align: middle; box-shadow: 0 0 6px rgba(0,0,0,0.2); }
        .brand-card .brand-actions { display: flex; gap: 8px; align-items: center; }
        .brand-card.active .brand-actions .switch-label { color: #1b5e20; font-weight: 600; font-size: 12px; }
        .section-divider { border-top: 1px solid #e5e7eb; margin: 24px 0; }
        .role-badge { display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .role-admin { background: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }
        .role-officer { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .user-row { background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px 20px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; transition: all 0.2s ease; }
        .user-row:hover { background: #f1f5f9; }
        .user-row .user-info { flex: 1; min-width: 200px; }
        .user-row .user-info h4 { color: #1f2937; margin: 0 0 3px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .user-row .user-info p { color: #6b7280; margin: 0; font-size: 12px; }
        .user-row form { display: inline-flex; gap: 6px; align-items: center; }
        .user-row select { padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 8px; background: #ffffff; color: #1f2937; font-size: 12px; font-family: inherit; }
    </style>
    </head>
<body>
    <?php $page_title = 'System Settings'; $show_year_selector = false; ?>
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
                    <h1>System Settings</h1>
                    <p>Manage your profile, program officers, and branding preferences.</p>
                </div>

                <?php if ($is_admin): ?>
                <!-- User Management (Admin only) -->
                <section class="settings-panel settings-card">
                    <header class="settings-card-head">
                        <div class="settings-card-icon"><i class="fa fa-users-gear"></i></div>
                        <div>
                            <h2>User Management</h2>
                            <p>Assign roles and brands to program officers. Admins can switch brands; officers are locked to their assigned brand.</p>
                        </div>
                    </header>
                    <div class="settings-card-body">

                    <?php foreach ($officers_list as $off): ?>
                        <div class="user-row">
                            <div class="user-info">
                                <h4>
                                    <?php echo htmlspecialchars($off['full_name'] ?: $off['username']); ?>
                                    <span class="role-badge <?php echo $off['role'] === 'admin' ? 'role-admin' : 'role-officer'; ?>"><?php echo ucfirst($off['role']); ?></span>
                                </h4>
                                <p>@<?php echo htmlspecialchars($off['username']); ?>
                                    <?php if ($off['brand_id'] && $off['role'] === 'officer'):
                                        $ub = getBrandById($conn, $off['brand_id']);
                                        ?> &middot; Brand: <?php echo htmlspecialchars($ub ? $ub['name'] : 'Unknown'); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <?php if ($off['username'] !== ($_SESSION['username'] ?? '')): ?>
                            <form method="POST">
                                <input type="hidden" name="user_id" value="<?php echo $off['id']; ?>">
                                <select name="edit_role">
                                    <option value="officer" <?php echo $off['role'] === 'officer' ? 'selected' : ''; ?>>Officer</option>
                                    <option value="admin" <?php echo $off['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                                <select name="edit_brand_id">
                                    <option value="0">No Brand</option>
                                    <?php foreach ($all_brands as $b): ?>
                                        <option value="<?php echo $b['id']; ?>" <?php echo $off['brand_id'] == $b['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($b['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="update_user" class="btn btn-sm btn-primary">Save</button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete user <?php echo htmlspecialchars($off['username']); ?>?');">
                                <button type="submit" name="delete_user" value="<?php echo $off['id']; ?>" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                            <?php else: ?>
                                <span style="color:#6b7280;font-size:12px;">You (cannot delete)</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <div class="section-divider"></div>

                    <h3 style="color:#1b5e20; font-size: 15px; margin-bottom: 14px; font-weight: 700;">Add New User</h3>
                    <form method="POST">
                        <div class="settings-form-grid">
                            <div class="form-group">
                                <label>Username *</label>
                                <input type="text" name="new_username" placeholder="e.g. officer2" required>
                            </div>
                            <div class="form-group">
                                <label>Password *</label>
                                <input type="password" name="new_password" placeholder="Min 6 characters" required>
                            </div>
                            <div class="form-group full">
                                <label>Full Name</label>
                                <input type="text" name="new_full_name" placeholder="e.g. Juan Dela Cruz">
                            </div>
                            <div class="form-group">
                                <label>Role</label>
                                <select name="new_role">
                                    <option value="officer">Officer (locked to brand)</option>
                                    <option value="admin">Admin (can switch brands)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Assign to Brand</label>
                                <select name="new_user_brand_id">
                                    <option value="0">None</option>
                                    <?php foreach ($all_brands as $b): ?>
                                        <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="add_user" class="btn btn-success">Add User</button>
                        </div>
                    </form>
                    </div>
                </section>
                <?php endif; ?>

                <?php if (!$is_finance): ?>
                <!-- Branding & Theme for Current Brand (both admin and officer) -->
                <section class="settings-panel settings-card">
                    <header class="settings-card-head">
                        <div class="settings-card-icon"><i class="fa fa-palette"></i></div>
                        <div>
                            <h2>Branding &amp; Theme</h2>
                            <p>Applies to <strong style="color:#2e7d32;"><?php echo htmlspecialchars($current_brand ? $current_brand['name'] : 'Current Brand'); ?></strong> — name, tagline, footer, theme color, and logo. The academic year range applies system-wide.</p>
                        </div>
                    </header>
                    <div class="settings-card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="settings-form-grid">
                            <div class="form-group">
                                <label>System Name</label>
                                <input type="text" name="system_name" value="<?php echo htmlspecialchars(systemName()); ?>" placeholder="e.g. Providence">
                                <p class="hint">Appears in the sidebar header, page titles, and print headers.</p>
                            </div>
                            <div class="form-group">
                                <label>Tagline</label>
                                <input type="text" name="system_tagline" value="<?php echo htmlspecialchars(systemTagline()); ?>" placeholder="e.g. Scholarship System">
                                <p class="hint">Shown under the system name in the sidebar.</p>
                            </div>
                            <div class="form-group">
                                <label>Logo</label>
                                <input type="file" name="logo" accept=".png,.jpg,.jpeg,.gif,.webp">
                                <p class="hint">PNG/JPG/GIF/WEBP, up to 2MB. Replaces the custom logo (default logo.png is preserved).</p>
                            </div>
                            <div class="form-group full">
                                <label>Footer / Copyright Text</label>
                                <input type="text" name="footer_text" value="<?php echo htmlspecialchars(getSetting('footer_text', '')); ?>" placeholder="e.g. &copy; 2026 Providence Scholarship System">
                                <p class="hint">Leave blank to auto-generate: &copy; [current year] + system name + tagline.</p>
                            </div>
                            <div class="form-group">
                                <label>Primary Theme Color</label>
                                <input type="color" name="primary_color" value="<?php echo htmlspecialchars(systemThemeColor()); ?>">
                                <p class="hint">Used for the sidebar, login card, and primary buttons.</p>
                            </div>
                            <div class="form-group">
                                <label>Current Logo</label>
                                <div class="current-logo">
                                    <img src="../<?php echo htmlspecialchars(systemLogoPath()); ?>?t=<?php echo time(); ?>" alt="<?php echo htmlspecialchars(systemLogoAlt()); ?>">
                                    <div>
                                        <p style="color:#1f2937;font-size:13px;">Current logo</p>
                                        <p style="color:#6b7280;font-size:12px;"><?php echo htmlspecialchars(systemLogoPath()); ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group full" style="margin-top: 8px;">
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                                    <input type="checkbox" name="reset_logo" value="1" style="width:16px;height:16px;accent-color:var(--accent);"> Reset logo to default
                                </label>
                            </div>
                            <div class="form-group">
                                <label>Academic Year Start</label>
                                <input type="number" name="academic_year_start" min="2000" max="2100" step="1" value="<?php echo htmlspecialchars(getSetting('academic_year_start', '')); ?>" placeholder="e.g. 2025">
                                <p class="hint">First year in the Academic Year selector.</p>
                            </div>
                            <div class="form-group">
                                <label>Academic Year End</label>
                                <input type="number" name="academic_year_end" min="2000" max="2100" step="1" value="<?php echo htmlspecialchars(getSetting('academic_year_end', '')); ?>" placeholder="e.g. 2030">
                                <p class="hint">Last year in the selector. Leave both blank to auto-detect from your data.</p>
                            </div>
                        </div>
                        <div class="form-actions" style="margin-top: 20px;">
                            <button type="submit" name="save_settings" class="btn btn-success">Save Settings</button>
                            <a href="dashboard.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                    </div>
                </section>
                <?php endif; ?>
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
</body>
</html>

