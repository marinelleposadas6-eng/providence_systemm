<?php
require '../config/session.php';
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'program_officer') {
    header("Location: ../auth/login_program_officer.php");
    exit();
}
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

require '../config/db.php';
require '../config/scholars_functions.php';

$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$message = '';
$error = '';

$auto_enabled = backupSetting('backup_auto_enabled', '1') === '1';
$interval_hours = max(1, (int)backupSetting('backup_interval_hours', '24'));
$retention_days = max(1, (int)backupSetting('backup_retention_days', '30'));
$last_run = (int)backupSetting('backup_last_run', '0');
$last_result = (string)backupSetting('backup_last_result', '');
$cron_token = (string)backupSetting('backup_cron_token', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['undo_delete'])) {
        $undo = restoreDeletedScholar($conn, $_POST['undo_delete']);
        if ($undo['success']) {
            logActivity($conn, 'Scholar', 'Restored', 'Undid deletion of scholar "' . $undo['name'] . '"');
            header("Location: backup_recovery.php?year=$selected_year&msg=scholar_restored");
            exit();
        }
        $error = $undo['error'];
    }

    if (isset($_POST['create_backup'])) {
        $result = createDatabaseBackup($conn, $db, 'manual');
        if ($result['ok']) {
            logActivity($conn, 'Backup', 'Created', 'Manual database backup: ' . $result['file']);
            header("Location: backup_recovery.php?year=$selected_year&msg=created");
            exit();
        }
        $error = $result['message'];
    }

    if (isset($_POST['upload_backup'])) {
        if (!isset($_FILES['backup_upload']) || $_FILES['backup_upload']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Please choose a backup file to upload.';
        } else {
            $result = saveUploadedBackup($_FILES['backup_upload']['tmp_name'], $_FILES['backup_upload']['name']);
            if ($result['ok']) {
                logActivity($conn, 'Backup', 'Uploaded', 'Imported backup file: ' . $result['file']);
                header("Location: backup_recovery.php?year=$selected_year&msg=uploaded");
                exit();
            }
            $error = $result['message'];
        }
    }

    if (isset($_POST['download_backup'])) {
        $path = backupResolvePath((string)($_POST['backup_file'] ?? ''));
        if (!$path) {
            $error = 'Invalid backup file.';
        } else {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            $name = basename($path);
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $name . '"');
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: no-store, no-cache, must-revalidate');
            readfile($path);
            exit();
        }
    }

    if (isset($_POST['delete_backup'])) {
        $path = backupResolvePath((string)($_POST['backup_file'] ?? ''));
        if (!$path) {
            $error = 'Invalid backup file.';
        } else {
            @unlink($path);
            @unlink($path . '.json');
            logActivity($conn, 'Backup', 'Deleted', 'Removed backup file: ' . basename($path));
            header("Location: backup_recovery.php?year=$selected_year&msg=deleted");
            exit();
        }
    }

    if (isset($_POST['restore_backup'])) {
        $name = (string)($_POST['backup_file'] ?? '');
        $path = backupResolvePath($name);
        if (!$path) {
            $error = 'Invalid backup file.';
        } elseif (($_POST['confirm_restore'] ?? '') !== '1') {
            $error = 'You must confirm the restore before it can proceed.';
        } else {
            $sql = (string)file_get_contents($path);
            $invalid = validateBackupSql($sql);
            if ($invalid !== null) {
                $error = $invalid;
            } else {
                $meta = is_file($path . '.json') ? json_decode((string)file_get_contents($path . '.json'), true) : null;
                if (is_array($meta) && !empty($meta['sha256']) && hash('sha256', $sql) !== $meta['sha256']) {
                    $error = 'The backup checksum does not match. The file may be damaged; restore was cancelled.';
                } else {
                    $safety = createDatabaseBackup($conn, $db, 'pre_restore');
                    if (!$safety['ok']) {
                        $error = 'Restore cancelled because a safety backup could not be created: ' . $safety['message'];
                    } else {
                        $result = restoreSqlDump($conn, $sql);
                        if (!$result['ok']) {
                            $error = 'Restore stopped after ' . $result['executed'] . ' statements: ' . $result['error']
                                . ' A safety backup was saved as ' . $safety['file'] . '.';
                        } else {
                            saveBackupSetting($conn, 'backup_last_restore', date('c'));
                            logActivity($conn, 'Backup', 'Restored', 'Database restored from: ' . $name);
                            header("Location: backup_recovery.php?year=$selected_year&msg=restored");
                            exit();
                        }
                    }
                }
            }
        }
    }

    if (isset($_POST['save_backup_settings'])) {
        $new_interval = max(1, min(720, (int)($_POST['interval_hours'] ?? 24)));
        $new_retention = max(1, min(365, (int)($_POST['retention_days'] ?? 30)));
        $new_auto = isset($_POST['auto_enabled']) ? '1' : '0';
        $new_token = trim((string)($_POST['cron_token'] ?? ''));

        if ($new_token !== '' && !preg_match('/^[A-Za-z0-9_-]{8,128}$/', $new_token)) {
            $error = 'Scheduler token must be 8-128 characters using letters, numbers, hyphen or underscore.';
        } else {
            saveBackupSetting($conn, 'backup_auto_enabled', $new_auto);
            saveBackupSetting($conn, 'backup_interval_hours', (string)$new_interval);
            saveBackupSetting($conn, 'backup_retention_days', (string)$new_retention);
            saveBackupSetting($conn, 'backup_cron_token', $new_token);
            logActivity($conn, 'Backup', 'Updated', 'Backup schedule: every ' . $new_interval . 'h, keep ' . $new_retention . ' days');
            header("Location: backup_recovery.php?year=$selected_year&msg=settings_saved");
            exit();
        }
    }
}

if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'created': $message = 'Database backup created successfully.'; break;
        case 'uploaded': $message = 'Backup file uploaded and ready to restore.'; break;
        case 'deleted': $message = 'Backup file deleted.'; break;
        case 'restored': $message = 'Database restored successfully from the selected backup.'; break;
        case 'settings_saved': $message = 'Backup schedule settings saved.'; break;
        case 'scholar_restored': $message = 'Scholar restored successfully.'; break;
    }
}

$backups = listDatabaseBackups();
$recent_deleted = listDeletedScholars($conn, getCurrentBrandId(), 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup &amp; Recovery | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    <style>
        .settings-page { max-width: 980px; }
        .settings-page-head { margin-bottom: 22px; }
        .settings-page-head h1 { color: #1b5e20; font-size: 22px; font-weight: 800; letter-spacing: -0.4px; margin: 0 0 4px; }
        .settings-page-head p { color: #6b7280; font-size: 13px; margin: 0; }
        .settings-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); margin-bottom: 20px; overflow: hidden; }
        .settings-card-head { display: flex; align-items: center; gap: 14px; padding: 16px 24px; border-bottom: 1px solid #eef2ee; background: #f8faf8; }
        .settings-card-head .settings-card-icon { width: 40px; height: 40px; border-radius: 10px; background: #e8f5e9; color: #1b5e20; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
        .settings-card-head h2 { color: #1b5e20; font-size: 16px; font-weight: 700; margin: 0; }
        .settings-card-head p { color: #6b7280; font-size: 12.5px; margin: 2px 0 0; }
        .settings-card-body { padding: 22px 24px; }
        .settings-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
        .settings-form-grid label { display: block; margin-bottom: 6px; color: #374151; font-size: 13px; font-weight: 600; }
        .settings-form-grid input[type="number"], .settings-form-grid input[type="text"] { width: 100%; padding: 10px 14px; border: 1.5px solid #d1d5db; border-radius: 10px; font-size: 14px; color: #1f2937; }
        .settings-form-grid .hint { color: #6b7280; font-size: 12px; margin: 4px 0 0; }
        .status-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; }
        .status-box { background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 16px; }
        .status-box span { display: block; color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; }
        .status-box strong { display: block; color: #1f2937; font-size: 14px; margin-top: 6px; word-break: break-word; }
        .backup-note { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 10px; padding: 12px 16px; font-size: 13px; line-height: 1.5; margin-bottom: 16px; }
        .backup-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .backup-table th { text-align: left; color: #374151; font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px; padding: 10px 12px; border-bottom: 1px solid #e5e7eb; background: #f9fafb; }
        .backup-table td { padding: 11px 12px; border-bottom: 1px solid #f1f5f9; color: #374151; vertical-align: middle; }
        .backup-table tr:last-child td { border-bottom: none; }
        .type-badge { display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; }
        .type-auto { background: #dbeafe; color: #1d4ed8; }
        .type-manual { background: #dcfce7; color: #166534; }
        .type-imported { background: #f3e8ff; color: #7e22ce; }
        .type-pre_restore { background: #fef3c7; color: #92400e; }
        .backup-actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .backup-actions label { display: inline-flex; align-items: center; gap: 4px; color: #b91c1c; font-size: 11px; font-weight: 600; }
        .backup-actions input[type="checkbox"] { width: 14px; height: 14px; accent-color: #dc2626; }
        .cron-command { display: block; margin-top: 10px; padding: 10px 12px; background: #0f172a; color: #a7f3d0; border-radius: 8px; font-size: 12px; word-break: break-all; }
    </style>
</head>
<body>
    <?php $page_title = 'Backup & Recovery'; $show_year_selector = false; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
        <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>

        <main class="main-content">
            <div class="content-area settings-page">
                <?php if ($message): ?>
                    <div class="alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="settings-page-head">
                    <h1>Backup &amp; Recovery</h1>
                    <p>Protect scholar records with regular database backups and restore them when data is lost.</p>
                </div>

                <section class="settings-card">
                    <header class="settings-card-head">
                        <div class="settings-card-icon"><i class="fa fa-shield-halved"></i></div>
                        <div>
                            <h2>Backup Status</h2>
                            <p>Automatic backups run whenever the system is used and the interval has elapsed.</p>
                        </div>
                    </header>
                    <div class="settings-card-body">
                        <div class="status-grid">
                            <div class="status-box"><span>Automatic Backup</span><strong><?php echo $auto_enabled ? 'Enabled' : 'Disabled'; ?></strong></div>
                            <div class="status-box"><span>Backup Interval</span><strong>Every <?php echo $interval_hours; ?> hour<?php echo $interval_hours === 1 ? '' : 's'; ?></strong></div>
                            <div class="status-box"><span>Last Backup</span><strong><?php echo $last_run > 0 ? date('M d, Y g:i A', $last_run) : 'Never'; ?></strong></div>
                            <div class="status-box"><span>Stored Backups</span><strong><?php echo count($backups); ?> file<?php echo count($backups) === 1 ? '' : 's'; ?></strong></div>
                            <div class="status-box"><span>Last Result</span><strong><?php echo $last_result === '' ? 'No activity yet' : htmlspecialchars($last_result); ?></strong></div>
                            <div class="status-box"><span>Retention</span><strong><?php echo $retention_days; ?> days (minimum 3 kept)</strong></div>
                        </div>
                    </div>
                </section>

                <section class="settings-card">
                    <header class="settings-card-head">
                        <div class="settings-card-icon"><i class="fa fa-database"></i></div>
                        <div>
                            <h2>Create a Backup Now</h2>
                            <p>Save a complete snapshot of the database, including all scholar records.</p>
                        </div>
                    </header>
                    <div class="settings-card-body">
                        <form method="POST">
                            <button type="submit" name="create_backup" class="btn btn-success"><i class="fa fa-download"></i> Create Backup</button>
                        </form>
                    </div>
                </section>

                <section class="settings-card">
                    <header class="settings-card-head">
                        <div class="settings-card-icon"><i class="fa fa-clock"></i></div>
                        <div>
                            <h2>Backup Schedule</h2>
                            <p>Configure how often backups are made and how long they are retained.</p>
                        </div>
                    </header>
                    <div class="settings-card-body">
                        <form method="POST">
                            <div class="settings-form-grid">
                                <div>
                                    <label><input type="checkbox" name="auto_enabled" value="1" <?php echo $auto_enabled ? 'checked' : ''; ?> style="width:16px;height:16px;accent-color:var(--accent);"> Enable automatic backups</label>
                                    <p class="hint">Runs on the next page request after the interval expires.</p>
                                </div>
                                <div>
                                    <label for="interval_hours">Interval (hours)</label>
                                    <input type="number" id="interval_hours" name="interval_hours" min="1" max="720" value="<?php echo $interval_hours; ?>" required>
                                </div>
                                <div>
                                    <label for="retention_days">Keep backups for (days)</label>
                                    <input type="number" id="retention_days" name="retention_days" min="1" max="365" value="<?php echo $retention_days; ?>" required>
                                    <p class="hint">The three newest backups are never deleted.</p>
                                </div>
                                <div>
                                    <label for="cron_token">Scheduler token (optional)</label>
                                    <input type="text" id="cron_token" name="cron_token" value="<?php echo htmlspecialchars($cron_token); ?>" placeholder="8+ characters" autocomplete="off">
                                    <p class="hint">Enables the scheduled task URL below. Leave blank to disable it.</p>
                                </div>
                            </div>
                            <div style="margin-top:18px;">
                                <button type="submit" name="save_backup_settings" class="btn btn-primary">Save Schedule</button>
                            </div>
                        </form>
                        <?php if ($cron_token !== ''): ?>
                            <code class="cron-command">php "<?php echo htmlspecialchars(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'run_backup.php'); ?>" --force</code>
                            <span class="hint">Or call run_backup.php?token=<?php echo htmlspecialchars($cron_token); ?> from a scheduled task.</span>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="settings-card">
                    <header class="settings-card-head">
                        <div class="settings-card-icon"><i class="fa fa-file-arrow-up"></i></div>
                        <div>
                            <h2>Upload a Backup</h2>
                            <p>Import a previously downloaded .sql backup so it can be restored from this page.</p>
                        </div>
                    </header>
                    <div class="settings-card-body">
                        <form method="POST" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:12px;align-items:end;">
                            <div style="flex:1;min-width:240px;">
                                <label for="backup_upload" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">Backup file (.sql, max 50MB)</label>
                                <input type="file" id="backup_upload" name="backup_upload" accept=".sql" class="form-control" required>
                            </div>
                            <button type="submit" name="upload_backup" class="btn btn-primary">Upload</button>
                        </form>
                    </div>
                </section>

                <section class="settings-card">
                    <header class="settings-card-head">
                        <div class="settings-card-icon"><i class="fa fa-rotate-left"></i></div>
                        <div>
                            <h2>Available Backups</h2>
                            <p>Download a copy, or restore the database to an earlier state.</p>
                        </div>
                    </header>
                    <div class="settings-card-body">
                        <div class="backup-note"><i class="fa fa-triangle-exclamation"></i> Restoring replaces the current database. A safety backup is created automatically before every restore, and you must confirm before it starts.</div>
                        <?php if (empty($backups)): ?>
                            <p style="color:#6b7280;font-size:13px;margin:0;">No backups yet. Create one above or enable automatic backups.</p>
                        <?php else: ?>
                            <div style="overflow-x:auto;">
                                <table class="backup-table">
                                    <thead>
                                        <tr>
                                            <th>Created</th>
                                            <th>Type</th>
                                            <th>Tables / Records</th>
                                            <th>Size</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($backups as $backup): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y g:i A', strtotime($backup['created_at'])); ?></td>
                                                <td><span class="type-badge type-<?php echo htmlspecialchars($backup['type']); ?>"><?php echo htmlspecialchars(str_replace('_', ' ', $backup['type'])); ?></span></td>
                                                <td><?php echo (int)$backup['tables']; ?> / <?php echo number_format((int)$backup['rows']); ?></td>
                                                <td><?php echo number_format((int)$backup['size'] / 1024, 1); ?> KB</td>
                                                <td>
                                                    <div class="backup-actions">
                                                        <form method="POST">
                                                            <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['name']); ?>">
                                                            <button type="submit" name="download_backup" class="btn btn-sm btn-secondary"><i class="fa fa-download"></i> Download</button>
                                                        </form>
                                                        <form method="POST" onsubmit="return confirm('Restore the database from this backup? Current data will be replaced.');">
                                                            <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['name']); ?>">
                                                            <label><input type="checkbox" name="confirm_restore" value="1" required> Confirm</label>
                                                            <button type="submit" name="restore_backup" class="btn btn-sm btn-warning"><i class="fa fa-rotate-left"></i> Restore</button>
                                                        </form>
                                                        <form method="POST" onsubmit="return confirm('Delete this backup file permanently?');">
                                                            <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['name']); ?>">
                                                            <button type="submit" name="delete_backup" class="btn btn-sm btn-danger"><i class="fa fa-trash"></i> Delete</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="settings-card">
                    <header class="settings-card-head">
                        <div class="settings-card-icon"><i class="fa fa-rotate-left"></i></div>
                        <div>
                            <h2>Recently Deleted Scholars</h2>
                            <p>Undo an accidental scholar deletion, including its tuition, renewal, monitoring, and requirement records.</p>
                        </div>
                    </header>
                    <div class="settings-card-body">
                        <?php if (empty($recent_deleted)): ?>
                            <p style="color:#6b7280;font-size:13px;margin:0;">No deleted scholars are waiting to be restored.</p>
                        <?php else: ?>
                            <?php foreach ($recent_deleted as $deleted): ?>
                                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #f1f5f9;">
                                    <span style="font-size:13px;color:#374151;">
                                        <strong><?php echo htmlspecialchars($deleted['scholar_name']); ?></strong>
                                        <span style="color:#6b7280;">&middot; #<?php echo (int)$deleted['scholar_id']; ?> &middot; deleted <?php echo date('M d, Y g:i A', strtotime($deleted['deleted_at'])); ?></span>
                                    </span>
                                    <form method="POST">
                                        <input type="hidden" name="undo_delete" value="<?php echo (int)$deleted['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-secondary"><i class="fa fa-rotate-left"></i> Restore</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <script>
        (function () {
            function closeSidebar() { document.body.classList.remove('sidebar-open'); }
            var links = document.querySelectorAll('.sidebar nav ul li[onclick]:not(.has-submenu)');
            for (var i = 0; i < links.length; i++) links[i].addEventListener('click', closeSidebar);
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
</body>
</html>
