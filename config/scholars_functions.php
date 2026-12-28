<?php

require_once __DIR__ . '/settings_functions.php';

function getScholarGrantAmount($conn, $scholar_type, $year, $brand_id = null) {
    $type = trim((string)($scholar_type ?? ''));
    if ($type === '') {
        return null;
    }

    if ($brand_id === null) $brand_id = getCurrentBrandId();

    $sql = "SELECT grant_amount FROM scholar_types WHERE name = ? AND year = ?";
    if ($brand_id > 0) $sql .= " AND brand_id = ?";
    $sql .= " ORDER BY id ASC LIMIT 1";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if ($brand_id > 0) {
            $stmt->bind_param("sii", $type, $year, $brand_id);
        } else {
            $stmt->bind_param("si", $type, $year);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $row = $result->fetch_assoc()) {
            $stmt->close();
            return (float)$row['grant_amount'];
        }
        $stmt->close();
    }

    return null;
}

function getScholarGrantOptions($conn, $year, $brand_id = null) {
    $optionsMap = [];

    if ($brand_id === null) $brand_id = getCurrentBrandId();

    $sql = "SELECT name, grant_amount FROM scholar_types WHERE year = ?";
    if ($brand_id > 0) $sql .= " AND brand_id = ?";
    $sql .= " ORDER BY name ASC";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if ($brand_id > 0) {
            $stmt->bind_param("ii", $year, $brand_id);
        } else {
            $stmt->bind_param("i", $year);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $value = trim($row['name'] ?: '');
            $label = trim($row['name'] ?: '');
            if ($value !== '' && strcasecmp($value, 'Caritas') !== 0) {
                $optionsMap[$value] = [
                    'value' => $value,
                    'label' => $label,
                    'grant_amount' => (float)$row['grant_amount'],
                ];
            }
        }
        $stmt->close();
    }

    return array_values($optionsMap);
}

function addScholar($conn, $data) {
    if (empty($data['name']) || empty($data['parish']) || empty($data['school_year'])) {
        return [
            'success' => false,
            'id' => null,
            'error' => 'Name, Parish, and School Year are required.'
        ];
    }

    $name = trim($data['name']);
    $age = isset($data['age']) ? (int)$data['age'] : 0;
    $gender = $data['gender'] ?? 'Other';
    $contact = trim($data['contact'] ?? '');
    $address = trim($data['address'] ?? '');
    $school = trim($data['school'] ?? '');
    $program = trim($data['program'] ?? '');
    $scholar_type = trim($data['scholar_type'] ?? '');
    $year_level = $data['year_level'] ?? '';
    $school_year = (int)$data['school_year'];
    $semester = in_array($data['semester'] ?? '', ['1st Semester', '2nd Semester'], true) ? $data['semester'] : '1st Semester';
    $gpa = (isset($data['gpa']) && $data['gpa'] !== '') ? (float)$data['gpa'] : null;
    $status = $data['status'] ?? 'New';
    $parish = trim($data['parish']);
    $birthday = !empty($data['birthday']) ? $data['birthday'] : null;
    $guardian_name = trim($data['guardian_name'] ?? '');
    $email = trim($data['email'] ?? '');
    $remarks = trim($data['remarks'] ?? '');
    $photo_path_val = $data['photo_path'] ?? null;
    $brand_id = getInsertBrandId($conn);

    $sql = "INSERT INTO scholars (brand_id, name, age, gender, contact, address, school, program, scholar_type, year_level, gpa, status, parish, birthday, guardian_name, email, remarks, photo, year, semester) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return ['success' => false, 'id' => null, 'error' => 'A system error occurred. Please try again.'];
    }
    $stmt->bind_param("isisssssssdsssssssis",
        $brand_id, $name, $age, $gender, $contact, $address,
        $school, $program, $scholar_type, $year_level, $gpa, $status,
        $parish, $birthday, $guardian_name, $email, $remarks,
        $photo_path_val, $school_year, $semester
    );

    if ($stmt->execute()) {
        $scholar_id = $stmt->insert_id;
        if (isset($data['create_tuition']) && $data['create_tuition']) {
            $tuition_sql = "INSERT INTO tuitions (brand_id, scholar_id, school_year, semester, tuition_fee, miscellaneous_fee, total_fee, amount_paid, balance, payment_status, date_paid, remarks, year) 
                           VALUES (?, ?, ?, ?, 0, 0, 0, 0, 0, 'Unpaid', NULL, '', ?)";
            $t_stmt = $conn->prepare($tuition_sql);
            if ($t_stmt) {
                $sy = (string)$school_year;
                $t_stmt->bind_param("iissi", $brand_id, $scholar_id, $sy, $semester, $school_year);
                $t_stmt->execute();
            }
        }
        return ['success' => true, 'id' => $scholar_id, 'error' => null];
    } else {
        return ['success' => false, 'id' => null, 'error' => 'A system error occurred. Please try again.'];
    }
}

function updateScholar($conn, $data, $parish_restriction = null) {
    if (empty($data['id'])) {
        return ['success' => false, 'error' => 'Scholar ID is required.'];
    }

    $id = (int)$data['id'];

    $stmt = $conn->prepare("SELECT * FROM scholars WHERE id = ?");
    if (!$stmt) {
        return ['success' => false, 'error' => 'A system error occurred. Please try again.'];
    }
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result || $result->num_rows == 0) {
        return ['success' => false, 'error' => 'Scholar not found.'];
    }
    $scholar = $result->fetch_assoc();

    if ($parish_restriction && $scholar['parish'] !== $parish_restriction) {
        return ['success' => false, 'error' => 'You may only edit scholars for your own parish.'];
    }

    $name = trim($data['name'] ?? '');
    // Guard: a partial update (e.g. status-only) must never blank an existing name.
    if ($name === '') $name = $scholar['name'];
    $age = isset($data['age']) ? (int)$data['age'] : $scholar['age'];
    $gender = $data['gender'] ?? $scholar['gender'];
    $contact = trim($data['contact'] ?? $scholar['contact']);
    $address = trim($data['address'] ?? $scholar['address']);
    $school = trim($data['school'] ?? $scholar['school']);
    $program = trim($data['program'] ?? $scholar['program']);
    $year_level = $data['year_level'] ?? $scholar['year_level'];
    $school_year = isset($data['school_year']) ? (int)$data['school_year'] : $scholar['year'];
    $semester = in_array($data['semester'] ?? '', ['1st Semester', '2nd Semester'], true) ? $data['semester'] : ($scholar['semester'] ?? '1st Semester');
    $gpa = (isset($data['gpa']) && $data['gpa'] !== '') ? (float)$data['gpa'] : ($scholar['gpa'] ?? null);
    $status = $data['status'] ?? $scholar['status'];
    $scholar_type = trim($data['scholar_type'] ?? ($scholar['scholar_type'] ?? ''));
    $parish = trim($data['parish'] ?? $scholar['parish']);
    $birthday = isset($data['birthday']) ? ($data['birthday'] ?: null) : ($scholar['birthday'] ?? null);
    $guardian_name = trim($data['guardian_name'] ?? $scholar['guardian_name']);
    $email = trim($data['email'] ?? $scholar['email']);
    $remarks = trim($data['remarks'] ?? $scholar['remarks']);

    $sql = "UPDATE scholars SET name=?, age=?, gender=?, contact=?, address=?, school=?, program=?, scholar_type=?, year_level=?, year=?, gpa=?, status=?, parish=?, birthday=?, guardian_name=?, email=?, remarks=?, semester=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return ['success' => false, 'error' => 'A system error occurred. Please try again.'];
    }
    $stmt->bind_param("sisssssssidsssssssi",
        $name, $age, $gender, $contact, $address,
        $school, $program, $scholar_type, $year_level, $school_year,
        $gpa, $status, $parish, $birthday, $guardian_name,
        $email, $remarks, $semester, $id
    );

    if ($stmt->execute()) {
        if (isset($data['photo_path']) && !empty($data['photo_path'])) {
            $old_photo = resolveScholarPhotoPath($scholar['photo'] ?? '');
            if ($old_photo !== '' && file_exists($old_photo)) {
                @unlink($old_photo);
            }
            $up_stmt = $conn->prepare("UPDATE scholars SET photo=? WHERE id=?");
            if ($up_stmt) {
                $up_stmt->bind_param("si", $data['photo_path'], $id);
                $up_stmt->execute();
            }
        }
        return ['success' => true, 'error' => null];
    } else {
        return ['success' => false, 'error' => 'A system error occurred. Please try again.'];
    }
}

function getScholarType($scholar) {
    return isset($scholar['scholar_type']) ? trim((string)$scholar['scholar_type']) : '';
}

function resolveScholarPhotoPath($photo) {
    $photo = trim((string)$photo);
    if ($photo === '') return '';
    if (preg_match('#^([A-Za-z]:[\\\\/]|/)#', $photo)) return $photo;
    $root = dirname(__DIR__);
    $rel = preg_replace('#^(\.\./)+#', '', $photo);
    return $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel);
}

function scholarUndoChildRows($conn, $table, $scholar_id) {
    $rows = [];
    $stmt = $conn->prepare("SELECT * FROM $table WHERE scholar_id = ?");
    if (!$stmt) return $rows;
    $stmt->bind_param('i', $scholar_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) $rows[] = $row;
    }
    $stmt->close();
    return $rows;
}

function scholarUndoPhotoBackup($photo_path) {
    $photo_path = trim((string)$photo_path);
    if ($photo_path === '' || !is_file($photo_path)) return null;

    $trash_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'scholars' . DIRECTORY_SEPARATOR . 'trash' . DIRECTORY_SEPARATOR;
    if (!is_dir($trash_dir) && !@mkdir($trash_dir, 0755, true)) return null;

    $ext = strtolower(pathinfo($photo_path, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) $ext = 'bin';
    $file = 'undo_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!@copy($photo_path, $trash_dir . $file)) return null;

    return 'uploads/scholars/trash/' . $file;
}

function createScholarUndoSnapshot($conn, $scholar, $payload, $photo_backup) {
    $stmt = $conn->prepare("INSERT INTO deleted_scholars (scholar_id, brand_id, scholar_name, parish, deleted_by, deleted_role, payload, photo_backup, photo_original, year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) return 0;

    $id = (int)$scholar['id'];
    $brand_id = isset($scholar['brand_id']) ? (int)$scholar['brand_id'] : null;
    $name = substr((string)($scholar['name'] ?? ''), 0, 150);
    $parish = isset($scholar['parish']) ? substr((string)$scholar['parish'], 0, 150) : null;
    $actor = isset($_SESSION['username']) ? substr((string)$_SESSION['username'], 0, 50) : null;
    $role = isset($_SESSION['user_role']) ? (string)$_SESSION['user_role'] : (isset($_SESSION['user_type']) ? (string)$_SESSION['user_type'] : '');
    $role = $role !== '' ? substr($role, 0, 20) : null;
    $original = isset($scholar['photo']) ? substr((string)$scholar['photo'], 0, 500) : null;
    $year = isset($scholar['year']) ? (int)$scholar['year'] : null;
    $json = json_encode($payload);

    $stmt->bind_param('iisssssssi', $id, $brand_id, $name, $parish, $actor, $role, $json, $photo_backup, $original, $year);
    if ($stmt->execute()) {
        $undo_id = (int)$conn->insert_id;
        $stmt->close();
        return $undo_id;
    }
    $stmt->close();
    return 0;
}

function restoreScholarUndoRows($conn, $table, array $rows) {
    $allowed = ['scholars', 'tuitions', 'renewals', 'monitoring', 'scholar_requirement_submissions'];
    if (!in_array($table, $allowed, true)) {
        throw new RuntimeException('Invalid restore table.');
    }

    foreach ($rows as $row) {
        if (!is_array($row) || empty($row)) continue;
        $columns = [];
        foreach (array_keys($row) as $column) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', (string)$column)) $columns[] = $column;
        }
        if (empty($columns)) continue;

        $column_sql = implode(', ', array_map(function ($c) { return '`' . $c . '`'; }, $columns));
        $marks = implode(', ', array_fill(0, count($columns), '?'));
        $stmt = $conn->prepare("INSERT INTO `$table` ($column_sql) VALUES ($marks)");
        if (!$stmt) throw new RuntimeException('Could not prepare restoration of ' . $table);

        $values = [];
        foreach ($columns as $column) {
            $value = $row[$column];
            $values[] = ($value === null) ? null : (string)$value;
        }
        $stmt->bind_param(str_repeat('s', count($columns)), ...$values);
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException($message ?: 'Could not restore a record.');
        }
        $stmt->close();
    }
}

function restoreDeletedScholar($conn, $undo_id) {
    $id = (int)$undo_id;
    $stmt = $conn->prepare("SELECT * FROM deleted_scholars WHERE id = ? AND restored_at IS NULL");
    if (!$stmt) return ['success' => false, 'error' => 'A system error occurred. Please try again.'];
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $undo = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$undo) {
        return ['success' => false, 'error' => 'This deletion cannot be undone (record not found or already restored).'];
    }
    $payload = json_decode((string)$undo['payload'], true);
    if (!is_array($payload) || empty($payload['scholar']) || !is_array($payload['scholar'])) {
        return ['success' => false, 'error' => 'The undo record is damaged and cannot be restored.'];
    }

    $scholar_id = (int)$undo['scholar_id'];
    $check = $conn->prepare("SELECT id FROM scholars WHERE id = ?");
    if ($check) {
        $check->bind_param('i', $scholar_id);
        $check->execute();
        $check->store_result();
        $exists = $check->num_rows > 0;
        $check->close();
        if ($exists) {
            return ['success' => false, 'error' => 'A scholar with this record ID already exists. No changes were made.'];
        }
    }

    $conn->begin_transaction();
    try {
        restoreScholarUndoRows($conn, 'scholars', [$payload['scholar']]);
        foreach (['tuitions', 'renewals', 'monitoring'] as $table) {
            if (!empty($payload[$table]) && is_array($payload[$table])) {
                restoreScholarUndoRows($conn, $table, $payload[$table]);
            }
        }
        if (!empty($payload['requirements']) && is_array($payload['requirements'])) {
            restoreScholarUndoRows($conn, 'scholar_requirement_submissions', $payload['requirements']);
        }

        if (!empty($undo['photo_backup'])) {
            $source = resolveScholarPhotoPath($undo['photo_backup']);
            $original = (string)($undo['photo_original'] ?? '');
            $destination = $original !== '' ? resolveScholarPhotoPath($original) : '';
            if ($source !== '' && $destination !== '' && is_file($source)) {
                $directory = dirname($destination);
                if (!is_dir($directory)) @mkdir($directory, 0755, true);
                if (@copy($source, $destination)) {
                    @unlink($source);
                } else {
                    $fallback = 'uploads/scholars/trash/' . basename($source);
                    $photo_stmt = $conn->prepare("UPDATE scholars SET photo = ? WHERE id = ?");
                    if ($photo_stmt) {
                        $photo_stmt->bind_param('si', $fallback, $scholar_id);
                        $photo_stmt->execute();
                        $photo_stmt->close();
                    }
                }
            }
        }

        $actor = isset($_SESSION['username']) ? substr((string)$_SESSION['username'], 0, 50) : null;
        $mark = $conn->prepare("UPDATE deleted_scholars SET restored_at = NOW(), restored_by = ? WHERE id = ? AND restored_at IS NULL");
        if ($mark) {
            $mark->bind_param('si', $actor, $id);
            $mark->execute();
            $mark->close();
        }
        $conn->commit();
        return ['success' => true, 'error' => null, 'scholar_id' => $scholar_id, 'name' => (string)$undo['scholar_name']];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['success' => false, 'error' => 'Could not restore the scholar: ' . $e->getMessage()];
    }
}

function listDeletedScholars($conn, $brand_id = null, $limit = 10) {
    $sql = "SELECT id, scholar_id, scholar_name, parish, deleted_by, deleted_at, year FROM deleted_scholars WHERE restored_at IS NULL";
    $params = [];
    $types = '';
    if ($brand_id !== null && (int)$brand_id > 0) {
        $sql .= " AND brand_id = ?";
        $params[] = (int)$brand_id;
        $types .= 'i';
    }
    $sql .= " ORDER BY deleted_at DESC, id DESC LIMIT " . max(1, (int)$limit);

    $stmt = $conn->prepare($sql);
    if (!$stmt) return [];
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) $rows[] = $row;
    }
    $stmt->close();
    return $rows;
}

function deleteScholar($conn, $scholar_id, $parish_restriction = null) {
    $id = (int)$scholar_id;

    $stmt = $conn->prepare("SELECT * FROM scholars WHERE id = ?");
    if (!$stmt) {
        return ['success' => false, 'error' => 'A system error occurred. Please try again.'];
    }
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result || $result->num_rows == 0) {
        return ['success' => false, 'error' => 'Scholar not found.'];
    }
    $scholar = $result->fetch_assoc();

    if ($parish_restriction && $scholar['parish'] !== $parish_restriction) {
        return ['success' => false, 'error' => 'You may only delete scholars for your own parish.'];
    }

    $photo_path = resolveScholarPhotoPath($scholar['photo'] ?? '');
    $photo_backup = scholarUndoPhotoBackup($photo_path);
    $payload = [
        'scholar' => $scholar,
        'tuitions' => scholarUndoChildRows($conn, 'tuitions', $id),
        'renewals' => scholarUndoChildRows($conn, 'renewals', $id),
        'monitoring' => scholarUndoChildRows($conn, 'monitoring', $id),
        'requirements' => scholarUndoChildRows($conn, 'scholar_requirement_submissions', $id),
    ];

    $undo_id = createScholarUndoSnapshot($conn, $scholar, $payload, $photo_backup);
    if ($undo_id <= 0) {
        return ['success' => false, 'error' => 'Could not create an undo snapshot. Deletion was cancelled; please try again.'];
    }

    if ($photo_path !== '' && file_exists($photo_path)) {
        @unlink($photo_path);
    }

    foreach (['tuitions', 'renewals', 'monitoring'] as $child_table) {
        $child_del = $conn->prepare("DELETE FROM $child_table WHERE scholar_id = ?");
        if ($child_del) {
            $child_del->bind_param("i", $id);
            $child_del->execute();
            $child_del->close();
        }
    }

    $del = $conn->prepare("DELETE FROM scholars WHERE id = ?");
    if (!$del) {
        return ['success' => false, 'error' => 'A system error occurred. Please try again.'];
    }
    $del->bind_param("i", $id);
    if ($del->execute()) {
        return ['success' => true, 'error' => null, 'undo_id' => $undo_id];
    } else {
        return ['success' => false, 'error' => 'A system error occurred. Please try again.'];
    }
}

function getScholarById($conn, $scholar_id) {
    $id = (int)$scholar_id;
    $stmt = $conn->prepare("SELECT * FROM scholars WHERE id = ?");
    if (!$stmt) return null;
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result && $result->num_rows > 0 ? $result->fetch_assoc() : null;
}

function getParishScholars($conn, $parish, $year = null, $brand_id = null) {
    if ($brand_id === null) $brand_id = getCurrentBrandId();
    if ($year) {
        $sql = "SELECT * FROM scholars WHERE parish = ? AND year = ?";
        if ($brand_id > 0) $sql .= " AND brand_id = ?";
        $sql .= " ORDER BY name ASC";
        $stmt = $conn->prepare($sql);
        if (!$stmt) return null;
        if ($brand_id > 0) {
            $stmt->bind_param("sii", $parish, $year, $brand_id);
        } else {
            $stmt->bind_param("si", $parish, $year);
        }
    } else {
        $sql = "SELECT * FROM scholars WHERE parish = ?";
        if ($brand_id > 0) $sql .= " AND brand_id = ?";
        $sql .= " ORDER BY name ASC";
        $stmt = $conn->prepare($sql);
        if (!$stmt) return null;
        if ($brand_id > 0) {
            $stmt->bind_param("si", $parish, $brand_id);
        } else {
            $stmt->bind_param("s", $parish);
        }
    }
    $stmt->execute();
    return $stmt->get_result();
}

function getAllScholarsByYear($conn, $year, $brand_id = null) {
    if ($brand_id === null) $brand_id = getCurrentBrandId();
    $sql = "SELECT * FROM scholars WHERE year = ?";
    if ($brand_id > 0) $sql .= " AND brand_id = ?";
    $sql .= " ORDER BY name ASC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return null;
    if ($brand_id > 0) {
        $stmt->bind_param("ii", $year, $brand_id);
    } else {
        $stmt->bind_param("i", $year);
    }
    $stmt->execute();
    return $stmt->get_result();
}

function handlePhotoUpload($file, $upload_dir, $upload_path) {
    if (!isset($file) || $file['error'] != 0) {
        return ['success' => false, 'path' => null, 'error' => null];
    }

    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        return ['success' => false, 'path' => null, 'error' => 'Invalid file type. Allowed: JPG, JPEG, PNG, GIF'];
    }

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $filename = uniqid() . '_' . time() . '.' . $ext;
    $destination = $upload_dir . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'path' => $upload_path . $filename, 'error' => null];
    } else {
        return ['success' => false, 'path' => null, 'error' => 'Failed to upload file.'];
    }
}

function getParishScholarCount($conn, $parish, $year = null, $brand_id = null) {
    if ($brand_id === null) $brand_id = getCurrentBrandId();
    if ($year) {
        $sql = "SELECT COUNT(*) as cnt FROM scholars WHERE parish = ? AND year = ?";
        if ($brand_id > 0) $sql .= " AND brand_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) return 0;
        if ($brand_id > 0) {
            $stmt->bind_param("sii", $parish, $year, $brand_id);
        } else {
            $stmt->bind_param("si", $parish, $year);
        }
    } else {
        $sql = "SELECT COUNT(*) as cnt FROM scholars WHERE parish = ?";
        if ($brand_id > 0) $sql .= " AND brand_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) return 0;
        if ($brand_id > 0) {
            $stmt->bind_param("si", $parish, $brand_id);
        } else {
            $stmt->bind_param("s", $parish);
        }
    }
    $stmt->execute();
    $result = $stmt->get_result();
    return $result ? (int)$result->fetch_assoc()['cnt'] : 0;
}

function getScholarTypeRequirements($conn, $scholar_type, $year, $brand_id = null) {
    static $cache = [];
    $requirements = [];
    if (empty($scholar_type)) {
        return $requirements;
    }

    if ($brand_id === null) $brand_id = getCurrentBrandId();

    $cache_key = $year . '|' . $scholar_type . '|' . $brand_id;
    if (array_key_exists($cache_key, $cache)) {
        return $cache[$cache_key];
    }

    $type_ids = [];
    $sql = "SELECT id FROM scholar_types WHERE year = ? AND name = ?";
    if ($brand_id > 0) $sql .= " AND brand_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if ($brand_id > 0) {
            $stmt->bind_param("isi", $year, $scholar_type, $brand_id);
        } else {
            $stmt->bind_param("is", $year, $scholar_type);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $type_ids[] = (int)$row['id'];
        }
        $stmt->close();
    }
    if (empty($type_ids)) {
        return $cache[$cache_key] = $requirements;
    }

    $in_list = implode(',', $type_ids);
    $res = $conn->query("SELECT requirement, category FROM scholar_type_requirements WHERE scholar_type_id IN ($in_list) ORDER BY category, id ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $requirements[] = $row;
        }
    }
    return $cache[$cache_key] = $requirements;
}

function saveScholarRequirements($conn, $scholar_id, $submitted_requirements) {
    $stmt = $conn->prepare("DELETE FROM scholar_requirement_submissions WHERE scholar_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $scholar_id);
        $stmt->execute();
        $stmt->close();
    }
    if (empty($submitted_requirements)) return;
    $stmt = $conn->prepare("INSERT INTO scholar_requirement_submissions (scholar_id, requirement, submitted, submitted_at) VALUES (?, ?, 1, NOW())");
    if ($stmt) {
        foreach ($submitted_requirements as $req) {
            $stmt->bind_param("is", $scholar_id, $req);
            $stmt->execute();
        }
        $stmt->close();
    }
}

function getScholarRequirements($conn, $scholar_id) {
    $result = [];
    $stmt = $conn->prepare("SELECT requirement, submitted FROM scholar_requirement_submissions WHERE scholar_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $scholar_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $result[$row['requirement']] = (int)$row['submitted'];
        }
        $stmt->close();
    }
    return $result;
}

/**
 * Compute a scholar's requirement completeness by comparing the required
 * items for their scholar type/year against what has actually been submitted.
 *
 * @return array status: 'complete' | 'incomplete' | 'none' (no requirements configured)
 */
function getScholarRequirementStatus($conn, $scholar_id, $scholar_type, $year, $brand_id = null) {
    $required_names = [];
    foreach (getScholarTypeRequirements($conn, $scholar_type, $year, $brand_id) as $req) {
        $name = trim($req['requirement'] ?? '');
        if ($name !== '') $required_names[$name] = true;
    }

    $submitted_names = [];
    foreach (getScholarRequirements($conn, $scholar_id) as $name => $sub) {
        if ((int)$sub === 1) $submitted_names[trim($name)] = true;
    }

    $missing = [];
    foreach (array_keys($required_names) as $name) {
        if (!isset($submitted_names[$name])) $missing[] = $name;
    }

    if (empty($required_names)) {
        $status = 'none';
    } else {
        $status = empty($missing) ? 'complete' : 'incomplete';
    }

    return [
        'status' => $status,
        'required' => array_keys($required_names),
        'submitted' => array_keys($submitted_names),
        'missing' => $missing,
        'required_count' => count($required_names),
        'submitted_count' => count($submitted_names),
    ];
}

function format_school_year($year) {
    return $year . '-' . ($year + 1);
}
?>
