<?php

/**
 * Backup and recovery helpers for the Providence scholarship database.
 *
 * Backups are plain SQL dumps written to storage/backups. The directory is
 * protected by .htaccess and files are only reachable through the admin
 * Backup & Recovery page.
 */

define('BACKUP_FORMAT_MARKER', '-- Backup format: providence-sql-v1');
define('BACKUP_MAX_UPLOAD_BYTES', 50 * 1024 * 1024);

function backupStorageDir() {
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups';
}

function ensureBackupStorage() {
    $dir = backupStorageDir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return is_dir($dir) && is_writable($dir) ? $dir : null;
}

function backupSetting($key, $default = null) {
    global $conn;
    static $table_ready = null;

    if (!($conn instanceof mysqli)) {
        return $default;
    }
    if ($table_ready === null) {
        $check = $conn->query("SHOW TABLES LIKE 'settings'");
        $table_ready = ($check && $check->num_rows > 0);
    }
    if (!$table_ready) {
        return $default;
    }

    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
    if (!$stmt) {
        return $default;
    }
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row ? $row['setting_value'] : $default;
}

function saveBackupSetting($conn, $key, $value) {
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('ss', $key, $value);
    $ok = $stmt->execute();
    $stmt->close();
    $GLOBALS['SETTINGS_CACHE'] = null;
    return $ok;
}

function backupQuoteIdentifier($name) {
    return '`' . str_replace('`', '``', (string)$name) . '`';
}

function buildDatabaseDump($conn, $dbName) {
    $lines = [
        '-- Providence System database backup',
        '-- Generated: ' . date('Y-m-d H:i:s'),
        '-- Database: ' . $dbName,
        BACKUP_FORMAT_MARKER,
        '-- END_HEADER',
        'SET FOREIGN_KEY_CHECKS = 0;',
        'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";',
        'SET NAMES utf8mb4;',
        '',
    ];

    $tables = [];
    $table_result = $conn->query('SHOW TABLES');
    if ($table_result) {
        while ($row = $table_result->fetch_array(MYSQLI_NUM)) {
            $tables[] = $row[0];
        }
    }

    $row_count = 0;
    foreach ($tables as $table) {
        $quoted = backupQuoteIdentifier($table);
        $create_result = $conn->query('SHOW CREATE TABLE ' . $quoted);
        $create_row = $create_result ? $create_result->fetch_array(MYSQLI_NUM) : null;
        if (!$create_row || empty($create_row[1])) {
            continue;
        }

        $lines[] = '-- Table: ' . $table;
        $lines[] = 'DROP TABLE IF EXISTS ' . $quoted . ';';
        $lines[] = rtrim(trim($create_row[1]), ';') . ';';

        $data_result = $conn->query('SELECT * FROM ' . $quoted);
        if (!$data_result) {
            continue;
        }

        $fields = [];
        while ($field = $data_result->fetch_field()) {
            $fields[] = backupQuoteIdentifier($field->name);
        }
        $field_sql = ' (' . implode(', ', $fields) . ')';

        $buffer = '';
        while ($row = $data_result->fetch_assoc()) {
            $values = [];
            foreach ($row as $value) {
                $values[] = ($value === null) ? 'NULL' : "'" . $conn->real_escape_string((string)$value) . "'";
            }
            $insert = 'INSERT INTO ' . $quoted . $field_sql . ' VALUES (' . implode(', ', $values) . ');';
            if (strlen($buffer) + strlen($insert) > 500000) {
                $lines[] = rtrim($buffer, "\n");
                $buffer = '';
            }
            $buffer .= $insert . "\n";
            $row_count++;
        }
        if ($buffer !== '') {
            $lines[] = rtrim($buffer, "\n");
        }
        $lines[] = '';
    }

    $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
    return [
        'sql' => implode("\n", $lines) . "\n",
        'tables' => count($tables),
        'rows' => $row_count,
    ];
}

function backupValidName($name) {
    return (bool)preg_match('/^providence_system_[0-9]{8}_[0-9]{6}_[a-f0-9]{6}_(auto|manual|scheduled|imported|pre_restore)\.sql$/', (string)$name);
}

function backupResolvePath($name) {
    if (!backupValidName($name)) {
        return null;
    }
    $dir = backupStorageDir();
    $path = $dir . DIRECTORY_SEPARATOR . $name;
    if (!is_file($path)) {
        return null;
    }
    $real_dir = realpath($dir);
    $real_path = realpath($path);
    if ($real_dir !== false && $real_path !== false && strpos($real_path, $real_dir . DIRECTORY_SEPARATOR) !== 0) {
        return null;
    }
    return $real_path !== false ? $real_path : $path;
}

function writeBackupFile($sql, $type, $extra = []) {
    $dir = ensureBackupStorage();
    if (!$dir) {
        return ['ok' => false, 'message' => 'The backup directory is missing or not writable.'];
    }

    $name = 'providence_system_' . date('Ymd_His') . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '_' . $type . '.sql';
    $path = $dir . DIRECTORY_SEPARATOR . $name;
    $tmp = $path . '.tmp';

    if (file_put_contents($tmp, $sql, LOCK_EX) === false) {
        @unlink($tmp);
        return ['ok' => false, 'message' => 'Could not write the backup file.'];
    }
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return ['ok' => false, 'message' => 'Could not finalize the backup file.'];
    }

    $meta = array_merge([
        'name' => $name,
        'type' => $type,
        'created_at' => date('c'),
        'size' => filesize($path),
        'sha256' => hash_file('sha256', $path),
    ], $extra);
    @file_put_contents($path . '.json', json_encode($meta), LOCK_EX);

    return ['ok' => true, 'message' => 'Backup created successfully.', 'file' => $name, 'path' => $path, 'meta' => $meta];
}

function createDatabaseBackup($conn, $dbName, $type = 'manual') {
    try {
        $dump = buildDatabaseDump($conn, $dbName);
        if (strlen($dump['sql']) < 100 || $dump['tables'] < 1) {
            return ['ok' => false, 'message' => 'The database dump was empty. No backup was saved.'];
        }
        return writeBackupFile($dump['sql'], $type, [
            'database' => $dbName,
            'tables' => $dump['tables'],
            'rows' => $dump['rows'],
        ]);
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => 'Backup failed: ' . $e->getMessage()];
    }
}

function listDatabaseBackups() {
    $dir = backupStorageDir();
    if (!is_dir($dir)) {
        return [];
    }

    $backups = [];
    $files = glob($dir . DIRECTORY_SEPARATOR . '*.sql');
    if (!$files) {
        return [];
    }
    foreach ($files as $path) {
        $name = basename($path);
        if (!backupValidName($name)) {
            continue;
        }
        $meta_path = $path . '.json';
        $meta = is_file($meta_path) ? json_decode((string)file_get_contents($meta_path), true) : null;
        $meta = is_array($meta) ? $meta : [];

        $meta['name'] = $name;
        $meta['path'] = $path;
        $meta['size'] = isset($meta['size']) ? (int)$meta['size'] : (int)filesize($path);
        $meta['created_at'] = $meta['created_at'] ?? date('c', filemtime($path));
        $meta['type'] = $meta['type'] ?? 'manual';
        $meta['rows'] = isset($meta['rows']) ? (int)$meta['rows'] : 0;
        $meta['tables'] = isset($meta['tables']) ? (int)$meta['tables'] : 0;
        $backups[] = $meta;
    }

    usort($backups, function ($a, $b) {
        return strtotime($b['created_at']) <=> strtotime($a['created_at']);
    });
    return $backups;
}

function pruneDatabaseBackups($retention_days) {
    $backups = listDatabaseBackups();
    if (count($backups) <= 3) {
        return 0;
    }
    $cutoff = time() - max(1, (int)$retention_days) * 86400;
    $removed = 0;
    foreach (array_slice($backups, 3) as $backup) {
        if (strtotime($backup['created_at']) >= $cutoff) {
            continue;
        }
        @unlink($backup['path']);
        @unlink($backup['path'] . '.json');
        $removed++;
    }
    return $removed;
}

function splitSqlStatements($sql) {
    $statements = [];
    $buffer = '';
    $length = strlen($sql);
    $quote = null;
    $line_comment = false;
    $block_comment = false;

    for ($i = 0; $i < $length; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $length) ? $sql[$i + 1] : '';

        if ($line_comment) {
            if ($ch === "\n" || $ch === "\r") {
                $line_comment = false;
                $buffer .= ' ';
            }
            continue;
        }
        if ($block_comment) {
            if ($ch === '*' && $next === '/') {
                $block_comment = false;
                $i++;
                $buffer .= ' ';
            }
            continue;
        }
        if ($quote !== null) {
            $buffer .= $ch;
            if ($ch === '\\') {
                if ($i + 1 < $length) {
                    $buffer .= $sql[$i + 1];
                    $i++;
                }
                continue;
            }
            if ($ch === $quote) {
                if ($next === $quote) {
                    $buffer .= $next;
                    $i++;
                    continue;
                }
                $quote = null;
            }
            continue;
        }

        if ($ch === '-' && $next === '-' && ($i + 2 >= $length || strpos(" \t\r\n", $sql[$i + 2]) !== false)) {
            $line_comment = true;
            $i++;
            continue;
        }
        if ($ch === '#') {
            $line_comment = true;
            continue;
        }
        if ($ch === '/' && $next === '*') {
            $block_comment = true;
            $i++;
            continue;
        }
        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $quote = $ch;
            $buffer .= $ch;
            continue;
        }
        if ($ch === ';') {
            $statement = trim($buffer);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $buffer = '';
            continue;
        }
        $buffer .= $ch;
    }

    $statement = trim($buffer);
    if ($statement !== '') {
        $statements[] = $statement;
    }
    return $statements;
}

function validateBackupSql($sql) {
    if (strpos($sql, BACKUP_FORMAT_MARKER) === false) {
        return 'This file is not a Providence System database backup.';
    }
    if (stripos($sql, 'CREATE TABLE `scholars`') === false) {
        return 'The backup does not contain the scholars table.';
    }
    if (count(splitSqlStatements($sql)) < 5) {
        return 'The backup file is incomplete or could not be read.';
    }
    return null;
}

function restoreSqlDump($conn, $sql) {
    $statements = splitSqlStatements($sql);
    $executed = 0;
    $conn->query('SET FOREIGN_KEY_CHECKS = 0');

    foreach ($statements as $statement) {
        if (!$conn->query($statement)) {
            $error = $conn->error;
            $conn->query('SET FOREIGN_KEY_CHECKS = 1');
            return [
                'ok' => false,
                'error' => $error,
                'executed' => $executed,
                'failed_statement' => substr($statement, 0, 180),
            ];
        }
        $executed++;
    }

    $conn->query('SET FOREIGN_KEY_CHECKS = 1');
    return ['ok' => true, 'executed' => $executed];
}

function saveUploadedBackup($tmp_file, $original_name) {
    if (!is_readable($tmp_file) || filesize($tmp_file) > BACKUP_MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'message' => 'The uploaded file is unreadable or exceeds 50MB.'];
    }
    if (strtolower(pathinfo((string)$original_name, PATHINFO_EXTENSION)) !== 'sql') {
        return ['ok' => false, 'message' => 'Only .sql backup files can be uploaded.'];
    }

    $sql = (string)file_get_contents($tmp_file);
    $invalid = validateBackupSql($sql);
    if ($invalid !== null) {
        return ['ok' => false, 'message' => $invalid];
    }

    return writeBackupFile($sql, 'imported', [
        'origin' => basename((string)$original_name),
        'tables' => 0,
        'rows' => 0,
    ]);
}

function maybeRunScheduledBackup($conn, $dbName) {
    if (!empty($GLOBALS['SKIP_AUTO_BACKUP'])) {
        return null;
    }
    if (backupSetting('backup_auto_enabled', '1') !== '1') {
        return null;
    }

    $interval = max(1, (int)backupSetting('backup_interval_hours', '24'));
    $last_run = (int)backupSetting('backup_last_run', '0');
    if ($last_run > 0 && (time() - $last_run) < $interval * 3600) {
        return null;
    }

    $dir = ensureBackupStorage();
    if (!$dir) {
        return null;
    }
    $lock = @fopen($dir . DIRECTORY_SEPARATOR . 'scheduler.lock', 'c');
    if (!$lock) {
        return null;
    }
    if (!flock($lock, LOCK_EX | LOCK_NB)) {
        fclose($lock);
        return null;
    }

    try {
        $result = createDatabaseBackup($conn, $dbName, 'auto');
        pruneDatabaseBackups((int)backupSetting('backup_retention_days', '30'));
    } catch (Throwable $e) {
        $result = ['ok' => false, 'message' => 'Backup failed: ' . $e->getMessage()];
    }

    saveBackupSetting($conn, 'backup_last_run', (string)time());
    saveBackupSetting($conn, 'backup_last_result', $result['ok'] ? 'success' : substr($result['message'], 0, 200));

    flock($lock, LOCK_UN);
    fclose($lock);
    return $result;
}
