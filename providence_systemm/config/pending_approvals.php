<?php

require_once __DIR__ . '/scholars_functions.php';

function createPendingChange($conn, $parish, $action, $scholar_id, $data) {
    $parish = trim($parish);
    $action = in_array($action, ['add', 'edit', 'delete'], true) ? $action : 'add';
    $scholar_id = $scholar_id ? (int)$scholar_id : null;
    $json = json_encode($data);

    $stmt = $conn->prepare("INSERT INTO pending_changes (parish, action, scholar_id, data) VALUES (?, ?, ?, ?)");
    if (!$stmt) return false;
    if ($scholar_id === null) {
        $stmt->bind_param("ssss", $parish, $action, $scholar_id, $json);
    } else {
        $stmt->bind_param("ssis", $parish, $action, $scholar_id, $json);
    }
    return $stmt->execute();
}

function getParishPendingCount($conn, $parish) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM pending_changes WHERE parish = ? AND status = 'pending'");
    if (!$stmt) return 0;
    $stmt->bind_param("s", $parish);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_assoc()['cnt'];
}

function getPendingApprovals($conn) {
    $result = [];
    $res = $conn->query("SELECT * FROM pending_changes WHERE status = 'pending' ORDER BY created_at ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) $result[] = $row;
    }
    return $result;
}

function applyPendingChange($conn, $id) {
    $id = (int)$id;
    $stmt = $conn->prepare("SELECT * FROM pending_changes WHERE id = ? AND status = 'pending'");
    if (!$stmt) return ['success' => false, 'error' => 'Pending record not found.'];
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $pending = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$pending) return ['success' => false, 'error' => 'Pending record not found.'];

    $data = json_decode($pending['data'] ?? '{}', true) ?: [];
    $parish = $pending['parish'];
    $scholar_id = (int)$pending['scholar_id'];
    $result = ['success' => false, 'error' => 'Unknown action.'];

    if ($pending['action'] == 'add') {
        $data['create_tuition'] = true;
        $insert = addScholar($conn, $data);
        if ($insert['success']) {
            saveScholarRequirements($conn, $insert['id'], $data['requirements'] ?? []);
            $result = ['success' => true, 'error' => null];
        } else {
            $result = $insert;
        }
    } elseif ($pending['action'] == 'edit') {
        $update = $data;
        $update['id'] = $scholar_id;
        $res = updateScholar($conn, $update, $parish);
        if ($res['success']) {
            saveScholarRequirements($conn, $scholar_id, $data['requirements'] ?? []);
            $result = ['success' => true, 'error' => null];
        } else {
            $result = $res;
        }
    } elseif ($pending['action'] == 'delete') {
        $result = deleteScholar($conn, $scholar_id, $parish);
    }

    if ($result['success']) {
        $upd = $conn->prepare("UPDATE pending_changes SET status = 'approved', resolved_at = NOW() WHERE id = ?");
        if ($upd) {
            $upd->bind_param("i", $id);
            $upd->execute();
            $upd->close();
        }
    }
    return $result;
}

function rejectPendingChange($conn, $id) {
    $id = (int)$id;
    $stmt = $conn->prepare("UPDATE pending_changes SET status = 'rejected', resolved_at = NOW() WHERE id = ? AND status = 'pending'");
    if (!$stmt) return ['success' => false, 'error' => 'Update failed.'];
    $stmt->bind_param("i", $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok ? ['success' => true, 'error' => null] : ['success' => false, 'error' => 'Update failed.'];
}

function pendingSummary($pending) {
    $data = json_decode($pending['data'] ?? '{}', true) ?: [];
    if ($pending['action'] == 'delete') {
        $name = $data['name'] ?? ('Scholar #' . $pending['scholar_id']);
        return 'Delete "' . $name . '"';
    }
    if ($pending['action'] == 'edit') {
        return 'Edit "' . ($data['name'] ?? ('Scholar #' . $pending['scholar_id'])) . '"';
    }
    return 'Add "' . ($data['name'] ?? 'New Scholar') . '" (' . ($data['parish'] ?? $pending['parish']) . ')';
}
?>