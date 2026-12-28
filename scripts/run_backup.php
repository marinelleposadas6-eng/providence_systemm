<?php
// Entry point for a scheduled task (Windows Task Scheduler / cron).
$GLOBALS['SKIP_AUTO_BACKUP'] = true;
require __DIR__ . '/../config/session.php';
require __DIR__ . '/../config/db.php';

$is_cli = PHP_SAPI === 'cli';
$token = $is_cli ? '' : (string)($_GET['token'] ?? '');
$stored_token = (string)backupSetting('backup_cron_token', '');

if (!$is_cli && ($stored_token === '' || !hash_equals($stored_token, $token))) {
    http_response_code(403);
    die('Forbidden');
}

$force = $is_cli && in_array('--force', $argv ?? [], true);
$result = createDatabaseBackup($conn, $db, $force ? 'manual' : 'scheduled');

if ($result['ok']) {
    pruneDatabaseBackups((int)backupSetting('backup_retention_days', '30'));
    saveBackupSetting($conn, 'backup_last_run', (string)time());
    saveBackupSetting($conn, 'backup_last_result', 'success');
}

if ($is_cli) {
    echo ($result['ok'] ? 'Backup created: ' : 'Backup failed: ') . $result['message'] . PHP_EOL;
} else {
    header('Content-Type: application/json');
    echo json_encode($result);
}
