<?php
require '../config/session.php';
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'program_officer') {
    header("Location: ../auth/login_program_officer.php");
    exit();
}

require '../config/db.php';
require '../config/scholars_functions.php';

$brand_id = getCurrentBrandId();

$default_school_year = (date('n') >= 7 ? date('Y') : date('Y') - 1);
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : $default_school_year;
$year_range = getAcademicYearRange();
$filter_parish = isset($_GET['parish']) ? trim($_GET['parish']) : '';
$filter_scholar_type = isset($_GET['scholar_type']) ? trim($_GET['scholar_type']) : '';
$filter_q = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter_req = isset($_GET['req']) ? trim($_GET['req']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$filter_semester = isset($_GET['semester']) ? trim($_GET['semester']) : '';
$parish_options = getParishOptions($conn);
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$is_finance = function_exists('isFinanceOfficer') && isFinanceOfficer();
if ($is_finance) { $action = 'list'; }
$message = '';
$error = '';

// Get tuition status for each scholar
$tuition_status = [];
$t_stmt = $conn->prepare("SELECT scholar_id, payment_status FROM tuitions WHERE year = ? AND brand_id = ?");
if ($t_stmt) {
    $t_stmt->bind_param("ii", $selected_year, $brand_id);
    $t_stmt->execute();
    $tuition_check = $t_stmt->get_result();
    if ($tuition_check) {
        while ($t = $tuition_check->fetch_assoc()) {
            if (!isset($tuition_status[$t['scholar_id']])) {
                $tuition_status[$t['scholar_id']] = $t['payment_status'];
            } elseif ($tuition_status[$t['scholar_id']] == 'Unpaid') {
                $tuition_status[$t['scholar_id']] = $t['payment_status'];
            }
        }
    }
}

if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    require_once __DIR__ . '/../config/export_functions.php';

    $export_q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $export_parish = isset($_GET['parish']) ? trim($_GET['parish']) : '';
    $export_type = isset($_GET['scholar_type']) ? trim($_GET['scholar_type']) : '';
    $export_status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $export_semester = isset($_GET['semester']) ? trim($_GET['semester']) : '';
    $export_scholars = null;
    if ($export_q !== '' || $export_parish !== '' || $export_type !== '' || $export_status !== '' || $export_semester !== '') {
        $e_conditions = ["brand_id = ?", "year = ?"];
        $e_params = [$brand_id, $selected_year];
        $e_types = "ii";
        if ($export_parish !== '') { $e_conditions[] = "parish = ?"; $e_params[] = $export_parish; $e_types .= "s"; }
        if ($export_type !== '') { $e_conditions[] = "scholar_type = ?"; $e_params[] = $export_type; $e_types .= "s"; }
        if ($export_status !== '') { $e_conditions[] = "status = ?"; $e_params[] = $export_status; $e_types .= "s"; }
        if ($export_semester !== '') { $e_conditions[] = "semester = ?"; $e_params[] = $export_semester; $e_types .= "s"; }
        if ($export_q !== '') {
            $e_conditions[] = "(name LIKE ? OR parish LIKE ? OR school LIKE ? OR program LIKE ?)";
            $e_like = '%' . $export_q . '%';
            array_push($e_params, $e_like, $e_like, $e_like, $e_like);
            $e_types .= "ssss";
        }
        $e_stmt = $conn->prepare("SELECT * FROM scholars WHERE " . implode(" AND ", $e_conditions) . " ORDER BY name ASC");
        if ($e_stmt) {
            $e_stmt->bind_param($e_types, ...$e_params);
            $e_stmt->execute();
            $export_scholars = $e_stmt->get_result();
        }
    } else {
        $export_scholars = getAllScholarsByYear($conn, $selected_year);
    }

    $filters = [];
    if ($export_parish !== '') $filters[] = 'Parish: ' . $export_parish;
    if ($export_type !== '') $filters[] = 'Scholar Type: ' . $export_type;
    if ($export_status !== '') $filters[] = 'Status: ' . $export_status;
    if ($export_semester !== '') $filters[] = 'Semester: ' . $export_semester;
    if ($export_q !== '') $filters[] = 'Search: ' . $export_q;
    if ($export_status === '') $filters[] = 'Scope: Active scholars (Graduated excluded)';

    $columns = [
        ['label' => '#', 'width' => 45, 'align' => 'center'],
        ['label' => 'Name', 'width' => 190, 'align' => 'left'],
        ['label' => 'Age', 'width' => 50, 'align' => 'center'],
        ['label' => 'Gender', 'width' => 70, 'align' => 'center'],
        ['label' => 'Contact', 'width' => 115, 'align' => 'left'],
        ['label' => 'Address', 'width' => 190, 'align' => 'left'],
        ['label' => 'School', 'width' => 170, 'align' => 'left'],
        ['label' => 'Program', 'width' => 150, 'align' => 'left'],
        ['label' => 'Year Level', 'width' => 90, 'align' => 'center'],
        ['label' => 'Semester', 'width' => 95, 'align' => 'center'],
        ['label' => 'Scholar Type', 'width' => 135, 'align' => 'left'],
        ['label' => 'Sailing Amount / Semester (₱)', 'width' => 160, 'align' => 'right'],
        ['label' => 'Parish', 'width' => 175, 'align' => 'left'],
        ['label' => 'Tuition Status', 'width' => 105, 'align' => 'center'],
        ['label' => 'GPA', 'width' => 60, 'align' => 'center'],
        ['label' => 'Birthday', 'width' => 105, 'align' => 'center'],
        ['label' => 'Guardian', 'width' => 160, 'align' => 'left'],
        ['label' => 'Email', 'width' => 180, 'align' => 'left'],
        ['label' => 'Remarks', 'width' => 220, 'align' => 'left'],
    ];

    excelExportStart(
        "Masterlist_of_Scholars_$selected_year.xls",
        'List of Scholars',
        $columns,
        [
            'sheet' => 'Scholars ' . $selected_year,
            'subtitle' => 'School Year ' . format_school_year($selected_year),
            'filters' => $filters,
            'landscape' => true,
        ]
    );

    $count = 0;
    if ($export_scholars) {
        while ($row = $export_scholars->fetch_assoc()) {
            if ($export_status !== 'Graduated' && ($row['status'] ?? '') === 'Graduated') continue;
            $count++;
            $scholar_type = getScholarType($row);
            $allowed_amount = getScholarGrantAmount($conn, $scholar_type, $selected_year);
            $t_status = $tuition_status[$row['id']] ?? 'N/A';
            $row_class = ($count % 2 === 0) ? ' class="row-alt"' : '';

            echo '<tr' . $row_class . '>';
            echo excelCell($count, 'integer');
            echo excelCell($row['name'], 'text', 'left', 'cell-name');
            echo excelCell($row['age'] ?? '', 'integer');
            echo excelCell($row['gender'] ?? '', 'text', 'center');
            echo excelCell($row['contact'] ?? '', 'text', 'left');
            echo excelCell($row['address'] ?? '', 'text', 'left');
            echo excelCell($row['school'] ?? '', 'text', 'left');
            echo excelCell($row['program'] ?? '', 'text', 'left');
            echo excelCell($row['year_level'] ?? '', 'text', 'center');
            echo excelCell($row['semester'] ?? '', 'text', 'center');
            echo excelCell($scholar_type ?: '-', 'text', 'left');
            echo excelCell($allowed_amount, 'currency');
            echo excelCell($row['parish'] ?? '', 'text', 'left');
            echo excelCell($t_status, 'text', 'center', excelStatusClass($t_status));
            echo excelCell($row['gpa'] ?? '', 'number', 'center');
            echo excelCell($row['birthday'] ?? '', 'date');
            echo excelCell($row['guardian_name'] ?? '', 'text', 'left');
            echo excelCell($row['email'] ?? '', 'text', 'left');
            echo excelCell($row['remarks'] ?? '', 'text', 'left', 'cell-wrap');
            echo '</tr>';
        }
    }
    if ($count === 0) echo excelEmptyRow('No scholars found for the selected filters.');

    excelExportEnd('Total scholars: ' . $count . '  |  School Year ' . format_school_year($selected_year));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($is_finance) {
        header('Location: scholars.php');
        exit();
    }
    $upload_dir = __DIR__ . '/../uploads/scholars/';
    $upload_path = '../uploads/scholars/';

    if (isset($_POST['add_scholar'])) {
        // Handle photo upload
        $photo_path = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $upload_result = handlePhotoUpload($_FILES['photo'], $upload_dir, $upload_path);
            if ($upload_result['success']) {
                $photo_path = $upload_result['path'];
            }
        }

        $submitted_year = !empty($_POST['school_year']) ? (int)$_POST['school_year'] : $selected_year;
        $name = trim(implode(' ', array_filter([$_POST['last_name'] ?? '', $_POST['first_name'] ?? '', $_POST['middle_name'] ?? ''])));

        $scholar_data = [
            'name' => $name,
            'age' => $_POST['age'] ?? '',
            'gender' => $_POST['gender'] ?? '',
            'contact' => $_POST['contact'] ?? '',
            'address' => $_POST['address'] ?? '',
            'school' => $_POST['school'] ?? '',
            'program' => $_POST['program'] ?? '',
            'scholar_type' => $_POST['scholar_type'] ?? '',
            'year_level' => $_POST['year_level'] ?? '',
            'school_year' => $submitted_year,
            'semester' => $_POST['semester'] ?? '1st Semester',
            'gpa' => $_POST['gpa'] ?? '',
            'status' => 'New',
            'parish' => $_POST['parish'] ?? '',
            'birthday' => $_POST['birthday'] ?? '',
            'guardian_name' => $_POST['guardian_name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'remarks' => $_POST['remarks'] ?? '',
            'photo_path' => $photo_path,
            'create_tuition' => true
        ];

        $result = addScholar($conn, $scholar_data);
        if ($result['success']) {
            $submitted_reqs = $_POST['requirements'] ?? [];
            if (!empty($submitted_reqs)) {
                saveScholarRequirements($conn, $result['id'], $submitted_reqs);
            }
            logActivity($conn, 'Scholar', 'Added', "Added scholar \"$name\" (#{$result['id']}, type: " . ($_POST['scholar_type'] ?? '') . ")", $submitted_year);            header("Location: scholars.php?year=$submitted_year&msg=scholar_added");
            exit();
        } else {
            $action = 'add';
            $error = $result['error'];
        }
    }

    if (isset($_POST['edit_scholar'])) {
        // Handle photo upload
        $photo_path = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $upload_result = handlePhotoUpload($_FILES['photo'], $upload_dir, $upload_path);
            if ($upload_result['success']) {
                $photo_path = $upload_result['path'];
            } elseif ($upload_result['error']) {
                $error = $upload_result['error'];
            }
        }

        $submitted_year = !empty($_POST['school_year']) ? (int)$_POST['school_year'] : $selected_year;
        $name = trim(implode(' ', array_filter([$_POST['last_name'] ?? '', $_POST['first_name'] ?? '', $_POST['middle_name'] ?? ''])));

        $scholar_data = [
            'id' => $_POST['id'] ?? 0,
            'name' => $name,
            'age' => $_POST['age'] ?? '',
            'gender' => $_POST['gender'] ?? '',
            'contact' => $_POST['contact'] ?? '',
            'address' => $_POST['address'] ?? '',
            'school' => $_POST['school'] ?? '',
            'program' => $_POST['program'] ?? '',
            'scholar_type' => $_POST['scholar_type'] ?? '',
            'year_level' => $_POST['year_level'] ?? '',
            'school_year' => $submitted_year,
            'semester' => $_POST['semester'] ?? '1st Semester',
            'gpa' => $_POST['gpa'] ?? '',
            'status' => in_array($_POST['status'] ?? '', ['New', 'Active', 'Inactive', 'Graduated', 'Dropped'], true) ? $_POST['status'] : 'Active',
            'parish' => $_POST['parish'] ?? '',
            'birthday' => $_POST['birthday'] ?? '',
            'guardian_name' => $_POST['guardian_name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'remarks' => $_POST['remarks'] ?? ''
        ];

        if ($photo_path) {
            $scholar_data['photo_path'] = $photo_path;
        }

        $result = updateScholar($conn, $scholar_data);
        if ($result['success']) {
            $submitted_reqs = $_POST['requirements'] ?? [];
            saveScholarRequirements($conn, $_POST['id'], $submitted_reqs);
            logActivity($conn, 'Scholar', 'Updated', "Updated scholar \"$name\" (#{$_POST['id']})", $submitted_year);
            header("Location: scholars.php?year=$submitted_year&msg=scholar_updated");
            exit();
        } else {
            $action = 'edit';
            $error = $result['error'];
        }
    }

    if (isset($_POST['undo_delete'])) {
        $result = restoreDeletedScholar($conn, $_POST['undo_delete']);
        if ($result['success']) {
            logActivity($conn, 'Scholar', 'Restored', 'Undid deletion of scholar "' . $result['name'] . '"', $selected_year);
            header("Location: scholars.php?year=$selected_year&msg=scholar_restored");
            exit();
        }
        $error = $result['error'];
    }

    if (isset($_POST['delete_scholar'])) {
        $del_name = '';
        $del_res = $conn->query("SELECT name, scholar_type FROM scholars WHERE id = " . (int)$_POST['delete_scholar']);
        if ($del_res && $del_res->num_rows) { $del_row = $del_res->fetch_assoc(); $del_name = $del_row['name'] . ' (type: ' . ($del_row['scholar_type'] ?: 'none') . ')'; }
        $result = deleteScholar($conn, $_POST['delete_scholar']);
        if ($result['success']) {
            logActivity($conn, 'Scholar', 'Deleted', "Deleted scholar \"$del_name\"", $selected_year);
            $undo_param = !empty($result['undo_id']) ? '&undo_id=' . (int)$result['undo_id'] : '';
            header("Location: scholars.php?year=$selected_year&msg=scholar_deleted$undo_param");
            exit();
        } else {
            $error = $result['error'];
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'scholar_added') $message = 'Scholar added successfully!';
    if ($_GET['msg'] == 'scholar_updated') $message = 'Scholar updated successfully!';
    if ($_GET['msg'] == 'scholar_deleted') $message = 'Scholar deleted successfully!';
    if ($_GET['msg'] == 'scholar_restored') $message = 'Scholar restored successfully!';
}

if ($filter_parish || $filter_scholar_type || $filter_q !== '' || $filter_status !== '' || $filter_semester !== '') {
    $conditions = ["brand_id = ?", "year = ?"];
    $params = [$brand_id, $selected_year];
    $types = "ii";
    if ($filter_parish) {
        $conditions[] = "parish = ?";
        $params[] = $filter_parish;
        $types .= "s";
    }
    if ($filter_scholar_type) {
        $conditions[] = "scholar_type = ?";
        $params[] = $filter_scholar_type;
        $types .= "s";
    }
    if ($filter_status !== '') {
        $conditions[] = "status = ?";
        $params[] = $filter_status;
        $types .= "s";
    }
    if ($filter_semester !== '') {
        $conditions[] = "semester = ?";
        $params[] = $filter_semester;
        $types .= "s";
    }
    if ($filter_q !== '') {
        $conditions[] = "(name LIKE ? OR parish LIKE ? OR school LIKE ? OR program LIKE ?)";
        $like = '%' . $filter_q . '%';
        array_push($params, $like, $like, $like, $like);
        $types .= "ssss";
    }
    $sql = "SELECT * FROM scholars WHERE " . implode(" AND ", $conditions) . " ORDER BY name ASC";
    $p_stmt = $conn->prepare($sql);
    if ($p_stmt) {
        $p_stmt->bind_param($types, ...$params);
        $p_stmt->execute();
        $scholars = $p_stmt->get_result();
    } else {
        $scholars = null;
    }
} else {
    $scholars = getAllScholarsByYear($conn, $selected_year);
}
$scholars = $scholars ? $scholars->fetch_all(MYSQLI_ASSOC) : [];
if ($filter_status !== 'Graduated') {
    $scholars = array_values(array_filter($scholars, function ($r) {
        return ($r['status'] ?? '') !== 'Graduated';
    }));
}
if (in_array($filter_req, ['complete', 'incomplete', 'none'], true)) {
    $scholars = array_values(array_filter($scholars, function ($r) use ($conn, $filter_req) {
        $st = getScholarRequirementStatus($conn, $r['id'], getScholarType($r), (int)$r['year']);
        return $st['status'] === $filter_req;
    }));
}
$scholar_count = count($scholars);

$all_schools = [];
$s_stmt = $conn->prepare("SELECT DISTINCT school FROM scholars WHERE school != '' AND brand_id = ? ORDER BY school ASC");
if ($s_stmt) {
    $s_stmt->bind_param("i", $brand_id);
    $s_stmt->execute();
    $schools_result = $s_stmt->get_result();
    if ($schools_result) {
        while ($row = $schools_result->fetch_assoc()) {
            $all_schools[] = $row['school'];
        }
    }
}

$scholar = null;
$scholar_type_options = getScholarGrantOptions($conn, $selected_year);
$existing_requirements = [];
if (($action == 'edit' || $action == 'view') && isset($_GET['id'])) {
    $scholar = getScholarById($conn, $_GET['id']);
    if (!$scholar) {
        header("Location: scholars.php?year=$selected_year");
        exit();
    }
    $existing_requirements = getScholarRequirements($conn, $scholar['id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masterlist of Scholars | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    <style>
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #334155;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            padding: 8px 14px;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease;
        }
        .checkbox-label:hover { border-color: #cbd5e1; background: #f1f5f9; }
        .checkbox-label input[type="checkbox"] {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }
        .scholars-toolbar {
            margin-bottom: 16px;
            padding: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }
        .scholars-filter-form {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .scholars-filter-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 12px;
            align-items: end;
        }
        .scholars-filter-group {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 5px;
        }
        .scholars-filter-group label {
            color: #475569;
            font-size: 12px;
            font-weight: 600;
        }
        .scholars-filter-group select,
        .scholars-filter-group input {
            width: 100%;
            min-height: 40px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #fff;
            color: #334155;
            font-size: 14px;
        }
        .scholars-filter-group select:focus,
        .scholars-filter-group input:focus {
            border-color: #2e7d32;
            outline: 2px solid rgba(46, 125, 50, 0.15);
        }
        .scholars-filter-actions {
            display: flex;
            min-height: 40px;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .scholars-filter-search {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 12px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
        }
        .scholars-filter-search .scholars-filter-group {
            flex: 1 1 280px;
            max-width: 420px;
        }
    </style>
    </head>
<body>
    <?php $page_title = 'Masterlist of Scholars'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>

        <main class="main-content">

            <div class="content-area">
                <?php
                    $print_report_title = 'List of Scholars - School Year ' . format_school_year($selected_year);
                    $print_report_meta = 'Masterlist of Scholars';
                    include __DIR__ . '/../partials/print_header.php';
                ?>
                <?php if ($message): ?>
                    <div class="alert-success">
                        <?php echo htmlspecialchars($message); ?>
                        <?php if (($_GET['msg'] ?? '') === 'scholar_deleted' && !empty($_GET['undo_id'])): ?>
                            <form method="POST" style="display:inline;margin-left:10px;">
                                <input type="hidden" name="undo_delete" value="<?php echo (int)$_GET['undo_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-primary">Undo Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php
                    $recent_deleted = listDeletedScholars($conn, $brand_id, 5);
                    if (!empty($recent_deleted)):
                ?>
                    <div class="table-container" style="margin-bottom:18px;">
                        <div class="table-header"><h2>Recently Deleted Scholars</h2></div>
                        <div style="padding:10px 20px;">
                            <?php foreach ($recent_deleted as $deleted): ?>
                                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                                    <span style="font-size:13px;color:#374151;">
                                        <strong><?php echo htmlspecialchars($deleted['scholar_name']); ?></strong>
                                        <span style="color:#6b7280;">&middot; deleted <?php echo date('M d, Y g:i A', strtotime($deleted['deleted_at'])); ?></span>
                                    </span>
                                    <form method="POST">
                                        <input type="hidden" name="undo_delete" value="<?php echo (int)$deleted['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-secondary"><i class="fa fa-rotate-left"></i> Restore</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($action == 'list'): ?>
                    <div class="table-container">
                        <div class="table-header">
                            <h2>Scholars (<?php echo $scholar_count; ?>)</h2>
                            <div style="display:flex;gap:8px;">
                                <a href="scholars.php?export=excel&amp;year=<?php echo $selected_year; ?>&amp;q=<?php echo urlencode($filter_q); ?>&amp;parish=<?php echo urlencode($filter_parish); ?>&amp;scholar_type=<?php echo urlencode($filter_scholar_type); ?>&amp;status=<?php echo urlencode($filter_status); ?>&amp;semester=<?php echo urlencode($filter_semester); ?>" class="btn btn-success">&#9654; Export Excel</a>
                                <?php if (!$is_finance): ?>
                            <a href="scholars.php?action=add&year=<?php echo $selected_year; ?>" class="btn btn-primary">+ Add Scholar</a>
                            <?php endif; ?>
                            </div>
                        </div>
                        <div class="scholars-toolbar">
                            <form method="GET" action="scholars.php" class="scholars-filter-form">
                                <input type="hidden" name="year" value="<?php echo $selected_year; ?>">
                                <div class="scholars-filter-options">
                                <div class="scholars-filter-group">
                                    <label for="parishFilter">Parish</label>
                                    <select id="parishFilter" name="parish" onchange="this.form.submit()">
                                        <option value="">All Parishes</option>
                                        <?php foreach ($parish_options as $parish_option): ?>
                                            <option value="<?php echo htmlspecialchars($parish_option); ?>" <?php echo $filter_parish === $parish_option ? 'selected' : ''; ?>><?php echo htmlspecialchars($parish_option); ?></option>
                                        <?php endforeach; ?>
                                        <?php if ($filter_parish && !in_array($filter_parish, $parish_options, true)): ?>
                                            <option value="<?php echo htmlspecialchars($filter_parish); ?>" selected><?php echo htmlspecialchars($filter_parish); ?></option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="scholars-filter-group">
                                    <label for="grantFilter">Scholarship Grant</label>
                                    <select id="grantFilter" name="scholar_type" onchange="this.form.submit()">
                                        <option value="">All Grants</option>
                                        <?php foreach ($scholar_type_options as $type): ?>
                                            <option value="<?php echo htmlspecialchars($type['value']); ?>" <?php echo $filter_scholar_type === $type['value'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($type['label']); ?></option>
                                        <?php endforeach; ?>
                                        <?php if ($filter_scholar_type && !in_array($filter_scholar_type, array_column($scholar_type_options, 'value'), true)): ?>
                                            <option value="<?php echo htmlspecialchars($filter_scholar_type); ?>" selected><?php echo htmlspecialchars($filter_scholar_type); ?></option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="scholars-filter-group">
                                    <label for="semFilter">Semester</label>
                                    <select id="semFilter" name="semester" onchange="this.form.submit()">
                                        <option value="">All Semesters</option>
                                        <option value="1st Semester" <?php echo $filter_semester === '1st Semester' ? 'selected' : ''; ?>>1st Semester</option>
                                        <option value="2nd Semester" <?php echo $filter_semester === '2nd Semester' ? 'selected' : ''; ?>>2nd Semester</option>
                                    </select>
                                </div>
                                <div class="scholars-filter-group">
                                    <label for="reqFilter">Requirements</label>
                                    <select id="reqFilter" name="req" onchange="this.form.submit()">
                                        <option value="">All</option>
                                        <option value="complete" <?php echo $filter_req === 'complete' ? 'selected' : ''; ?>>Complete</option>
                                        <option value="incomplete" <?php echo $filter_req === 'incomplete' ? 'selected' : ''; ?>>Incomplete</option>
                                    </select>
                                </div>
                                <div class="scholars-filter-group">
                                    <label for="statusFilter">Status</label>
                                    <select id="statusFilter" name="status" onchange="this.form.submit()">
                                        <option value="">All Statuses</option>
                                        <?php foreach (['New', 'Active', 'Inactive', 'Graduated', 'Dropped'] as $st): ?>
                                            <option value="<?php echo $st; ?>" <?php echo $filter_status === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                </div>
                                <div class="scholars-filter-search">
                                <div class="scholars-filter-group">
                                    <label for="searchFilter">Search</label>
                                    <input type="text" id="searchFilter" name="q" placeholder="Name, parish, school..." value="<?php echo htmlspecialchars($filter_q); ?>">
                                </div>
                                <div class="scholars-filter-actions">
                                    <button type="submit" class="btn btn-secondary">Search</button>
                                    <?php if ($filter_parish || $filter_scholar_type || $filter_q !== '' || $filter_req !== '' || $filter_status !== '' || $filter_semester !== ''): ?>
                                        <a href="scholars.php?year=<?php echo $selected_year; ?>" class="btn btn-sm btn-secondary">Clear Filters</a>
                                    <?php endif; ?>
                                </div>
                                </div>
                            </form>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th class="num-col">#</th>
                                    <th class="no-print">Photo</th>
                                    <th>Name</th>
                                    <th>Status</th>
                                    <th>Age</th>
                                    <th>School</th>
                                    <th>Program</th>
                                    <th>Scholarship Incharge</th>
                                    <th style="text-align:center;">Sailing Amount (per semester)</th>
                                    <th>Parish</th>
                                    <th>Tuition Status</th>
                                    <th>Requirements</th>
                                    <?php if (!$is_finance): ?>
                                <th class="actions-col">Actions</th>
                                <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($scholars)): ?>
                                    <?php foreach ($scholars as $index => $row): ?>
                                        <tr>
                                            <td class="num-col"><?php echo $index + 1; ?></td>
                                            <td class="no-print"><?php if (!empty($row['photo']) && file_exists($row['photo'])): ?><img src="<?php echo htmlspecialchars($row['photo']); ?>" alt="Photo" style="width:40px;height:40px;border-radius:4px;object-fit:cover;"><?php else: ?><div style="width:40px;height:40px;border-radius:4px;background:#e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:16px;">&#128100;</div><?php endif; ?></td>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td><span class="status-badge status-<?php echo strtolower($row['status']); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                            <td><?php echo (int)$row['age']; ?></td>
                                            <td><?php echo htmlspecialchars($row['school']); ?></td>
                                            <td><?php echo htmlspecialchars($row['program']); ?></td>
                                            <td><?php echo htmlspecialchars(getScholarType($row) ?: '-'); ?></td>
                                            <td style="text-align:center;"><?php 
                                                $display_scholar_type = getScholarType($row);
                                                $allowed_amount = getScholarGrantAmount($conn, $display_scholar_type, $selected_year);
            $allowed = $allowed_amount !== null ? '&#8369;' . number_format($allowed_amount, 2) : '-';
                                                echo $allowed;
                                            ?></td>
                                            <td><?php echo htmlspecialchars($row['parish'] ?? '-'); ?></td>
                                            <td><?php if (isset($tuition_status[$row['id']])): ?><span class="status-badge <?php echo $tuition_status[$row['id']] == 'Paid' ? 'status-active' : ($tuition_status[$row['id']] == 'Partial' ? 'status-dropped' : 'status-inactive'); ?>"><?php echo $tuition_status[$row['id']]; ?></span><?php else: ?><span class="status-badge status-inactive">N/A</span><?php endif; ?></td>
                                            <td>
                                                <?php $req_status = getScholarRequirementStatus($conn, $row['id'], getScholarType($row), (int)$row['year']); ?>
                                                <?php if ($req_status['status'] === 'complete'): ?>
                                                    <span class="status-badge status-active" title="<?php echo (int)$req_status['submitted_count']; ?> of <?php echo (int)$req_status['required_count']; ?> submitted">Complete</span>
                                                <?php elseif ($req_status['status'] === 'incomplete'): ?>
                                                    <span class="status-badge status-incomplete" title="Missing: <?php echo htmlspecialchars(implode(', ', $req_status['missing'])); ?>">Incomplete</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-cancelled" title="No requirements configured for this scholar type">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="actions">
                                                <div class="actions-menu">
                                                    <button type="button" class="actions-toggle" aria-haspopup="true" aria-expanded="false" aria-label="Actions" onclick="toggleActionsMenu(this, event)"><i class="fa fa-ellipsis-vertical"></i></button>
                                                    <div class="actions-dropdown">
                                                        <a href="scholars.php?action=view&id=<?php echo $row['id']; ?>&year=<?php echo $selected_year; ?>" class="actions-item"><i class="fa fa-eye"></i> View</a>
                                                        <?php if (!$is_finance): ?>
                                                        <a href="tuition.php?action=add&year=<?php echo $selected_year; ?>&scholar=<?php echo $row['id']; ?>" class="actions-item"><i class="fa fa-money-bill-wave"></i> Tuition</a>
                                                        <a href="scholars.php?action=edit&id=<?php echo $row['id']; ?>&year=<?php echo $selected_year; ?>" class="actions-item"><i class="fa fa-pen"></i> Edit</a>
                                                        <form method="POST" onsubmit="return confirm('Delete this scholar?');">
                                                            <button type="submit" name="delete_scholar" value="<?php echo $row['id']; ?>" class="actions-item actions-item-danger"><i class="fa fa-trash"></i> Delete</button>
                                                        </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="<?php echo $is_finance ? 12 : 13; ?>" class="empty-state"><div class="icon">&#127891;</div><p>No scholars found for <?php echo $selected_year; ?><?php if ($filter_q !== ''): ?> matching "<?php echo htmlspecialchars($filter_q); ?>"<?php endif; ?><?php if ($filter_parish): ?> in <?php echo htmlspecialchars($filter_parish); ?><?php endif; ?><?php if ($filter_scholar_type): ?> with type <?php echo htmlspecialchars($filter_scholar_type); ?><?php endif; ?><?php if ($filter_status !== ''): ?> with status <?php echo htmlspecialchars($filter_status); ?><?php endif; ?></p><p><small>Click "Add Scholar" to get started</small></p></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php elseif ($action == 'view'): ?>
                    <div class="form-container">
                        <h2>Scholar Details</h2>
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label>Name</label>
                                <p><?php echo htmlspecialchars($scholar['name']); ?></p>
                            </div>
                            <div class="form-group">
                                <label>Age</label>
                                <p><?php echo (int)$scholar['age']; ?></p>
                            </div>
                            <div class="form-group">
                                <label>Gender</label>
                                <p><?php echo htmlspecialchars($scholar['gender']); ?></p>
                            </div>
                            <div class="form-group">
                                <label>Contact</label>
                                <p><?php echo htmlspecialchars($scholar['contact']); ?></p>
                            </div>
                            <div class="form-group full-width">
                                <label>Address</label>
                                <p><?php echo nl2br(htmlspecialchars($scholar['address'])); ?></p>
                            </div>
                            <div class="form-group">
                                <label>School</label>
                                <p><?php echo htmlspecialchars($scholar['school']); ?></p>
                            </div>
                            <div class="form-group">
                                <label>Program</label>
                                <p><?php echo htmlspecialchars($scholar['program']); ?></p>
                            </div>
                            <div class="form-group">
                                <label>School Year</label>
                                <p><?php echo htmlspecialchars(format_school_year($scholar['year'])); ?></p>
                            </div>
                            <div class="form-group">
                                <label>Year Level</label>
                                <p><?php echo htmlspecialchars($scholar['year_level']); ?></p>
                            </div>
                            <div class="form-group">
                                <label>GPA</label>
                                <p><?php echo $scholar['gpa'] ? $scholar['gpa'] : '-'; ?></p>
                            </div>
                            <div class="form-group">
                                <label>Scholarship Incharge</label>
                                <p><?php echo htmlspecialchars(getScholarType($scholar)); ?></p>
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <p><?php echo htmlspecialchars($scholar['status'] ?? '-'); ?></p>
                            </div>
                            <div class="form-group full-width">
                                <label>Parish</label>
                                <p><?php echo htmlspecialchars($scholar['parish'] ?? '-'); ?></p>
                            </div>
                            <div class="form-group">
                                <label>Birthday</label>
                                <p><?php echo ($scholar['birthday'] ?? '') ? date('M d, Y', strtotime($scholar['birthday'])) : '-'; ?></p>
                            </div>
                            <div class="form-group">
                                <label>Guardian</label>
                                <p><?php echo htmlspecialchars($scholar['guardian_name'] ?? '-'); ?></p>
                            </div>
                            <div class="form-group full-width">
                                <label>Email</label>
                                <p><?php echo htmlspecialchars($scholar['email'] ?? '-'); ?></p>
                            </div>
                            <div class="form-group full-width">
                                <label>Remarks</label>
                                <p><?php echo nl2br(htmlspecialchars($scholar['remarks'] ?? '-')); ?></p>
                            </div>
                            <div class="form-group full-width">
                                <label>Photo</label>
                                <?php if (!empty($scholar['photo']) && file_exists($scholar['photo'])): ?>
                                    <img src="<?php echo htmlspecialchars($scholar['photo']); ?>" alt="Photo" style="width:120px;height:120px;border-radius:12px;object-fit:cover;border:2px solid #e5e7eb;">
                                <?php else: ?>
                                    <div style="width:120px;height:120px;border-radius:12px;background:#e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:32px;">&#128100;</div>
                                <?php endif; ?>
                            </div>
                            <?php
                                $scholar_reqs = getScholarTypeRequirements($conn, getScholarType($scholar), (int)$scholar['year']);
                                $req_status = getScholarRequirementStatus($conn, $scholar['id'], getScholarType($scholar), (int)$scholar['year']);
                                $submitted_map = getScholarRequirements($conn, $scholar['id']);
                            ?>
                            <?php if (!empty($scholar_reqs)): ?>
                                <div class="form-group full-width">
                                    <label>
                                        Requirements
                                        <?php if ($req_status['status'] === 'complete'): ?>
                                            <span class="status-badge status-active" style="margin-left:8px;">Complete</span>
                                        <?php elseif ($req_status['status'] === 'incomplete'): ?>
                                            <span class="status-badge status-incomplete" style="margin-left:8px;">Incomplete</span>
                                        <?php endif; ?>
                                    </label>
                                    <ul style="margin:0;padding-left:0;line-height:1.9;list-style:none;">
                                        <?php foreach ($scholar_reqs as $req):
                                            $rn = trim($req['requirement'] ?? '');
                                            $is_submitted = isset($submitted_map[$rn]) && (int)$submitted_map[$rn] === 1;
                                        ?>
                                            <li>
                                                <span style="display:inline-block;width:16px;font-weight:700;color:<?php echo $is_submitted ? '#16a34a' : '#dc2626'; ?>;"><?php echo $is_submitted ? '&#10003;' : '&#10007;'; ?></span>
                                                <span style="color:<?php echo $is_submitted ? '#334155' : '#dc2626'; ?>;"><?php echo htmlspecialchars($rn); ?></span>
                                                <span style="font-size:11px;color:#94a3b8;"><?php echo $is_submitted ? 'submitted' : 'missing'; ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <?php if ($req_status['status'] === 'incomplete'): ?>
                                        <p class="hint" style="color:#dc2626;">Missing <?php echo count($req_status['missing']); ?> of <?php echo (int)$req_status['required_count']; ?> requirement(s).</p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="form-actions">
                            <a href="scholars.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary">Back to List</a>
                        </div>
                    </div>
                <?php elseif ($action == 'add' || $action == 'edit'): ?>
                    <div class="form-container">
                        <h2><?php echo $action == 'add' ? 'Add New Scholar' : 'Edit Scholar'; ?></h2>
                        <form method="POST" action="scholars.php?year=<?php echo $selected_year; ?>" enctype="multipart/form-data">
                            <?php if ($action == 'edit'): ?>
                                <input type="hidden" name="id" value="<?php echo $scholar['id']; ?>">
                            <?php endif; ?>

                            <div class="form-grid">

                                <div class="form-section-title">Personal Information</div>

                                <?php
                                    $s_last = $s_first = $s_middle = '';
                                    if ($action == 'edit') {
                                        $parts = explode(' ', trim($scholar['name']));
                                        $s_last = array_pop($parts);
                                        $s_first = array_shift($parts);
                                        $s_middle = implode(' ', $parts);
                                    }
                                ?>
                                <div class="form-group">
                                    <label>Last Name *</label>
                                    <input type="text" name="last_name" required placeholder="e.g. Dela Cruz" value="<?php echo htmlspecialchars($s_last); ?>">
                                </div>
                                <div class="form-group">
                                    <label>First Name *</label>
                                    <input type="text" name="first_name" required placeholder="e.g. Juan" value="<?php echo htmlspecialchars($s_first); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Middle Name</label>
                                    <input type="text" name="middle_name" placeholder="e.g. Garcia" value="<?php echo htmlspecialchars($s_middle); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Age *</label>
                                    <input type="number" name="age" required placeholder="e.g. 18" value="<?php echo $action == 'edit' ? $scholar['age'] : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Gender *</label>
                                    <select name="gender" required>
                                        <option value="">-- Select Gender --</option>
                                        <option value="Male" <?php echo ($action == 'edit' && $scholar['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo ($action == 'edit' && $scholar['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Birthday</label>
                                    <input type="date" name="birthday" value="<?php echo $action == 'edit' ? ($scholar['birthday'] ?? '') : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Contact</label>
                                    <input type="text" name="contact" placeholder="e.g. 09171234567" value="<?php echo $action == 'edit' ? htmlspecialchars($scholar['contact']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Guardian's Name</label>
                                    <input type="text" name="guardian_name" placeholder="e.g. Maria Dela Cruz (Mother)" value="<?php echo $action == 'edit' ? htmlspecialchars($scholar['guardian_name'] ?? '') : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Email Address</label>
                                    <input type="email" name="email" placeholder="e.g. scholar@email.com" value="<?php echo $action == 'edit' ? htmlspecialchars($scholar['email'] ?? '') : ''; ?>">
                                </div>
                                <div class="form-group full-width">
                                    <label>Address</label>
                                    <textarea name="address" placeholder="e.g. 123 Rizal St., Brgy. San Jose, Manila"><?php echo $action == 'edit' ? htmlspecialchars($scholar['address']) : ''; ?></textarea>
                                </div>
                                <div class="form-group full-width">
                                    <label>Parish</label>
                                    <select name="parish">
                                        <option value="">-- Select Parish --</option>
                                        <?php foreach (getParishOptions($conn) as $parish_option): ?>
                                            <option value="<?php echo htmlspecialchars($parish_option); ?>" <?php echo ($action == 'edit' && ($scholar['parish'] ?? '') == $parish_option) ? 'selected' : ''; ?>><?php echo htmlspecialchars($parish_option); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-section-title">Academic Information</div>

                                <div class="form-group">
                                    <label>S.Y.</label>
                                    <input type="text" readonly value="<?php echo $selected_year . '-' . ($selected_year + 1); ?>" style="background:#f3f4f6;">
                                    <input type="hidden" name="school_year" value="<?php echo $selected_year; ?>">
                                </div>

                                <div class="form-group">
                                    <label>Semester</label>
                                    <select name="semester">
                                        <option value="1st Semester" <?php echo ($action != 'edit' || ($scholar['semester'] ?? '') == '1st Semester') ? 'selected' : ''; ?>>1st Semester</option>
                                        <option value="2nd Semester" <?php echo ($action == 'edit' && ($scholar['semester'] ?? '') == '2nd Semester') ? 'selected' : ''; ?>>2nd Semester</option>
                                    </select>
                                </div>

                                <div class="form-group full-width">
                                    <label>School *</label>
                                    <input type="text" name="school" list="school-list" required placeholder="e.g. University of the Philippines" value="<?php echo $action == 'edit' ? htmlspecialchars($scholar['school']) : ''; ?>">
                                    <datalist id="school-list">
                                        <?php foreach ($all_schools as $s): ?>
                                            <option value="<?php echo htmlspecialchars($s); ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                <div class="form-group">
                                    <label>Program</label>
                                    <input type="text" name="program" placeholder="e.g. BS Computer Science" value="<?php echo $action == 'edit' ? htmlspecialchars($scholar['program']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Year Level *</label>
                                    <select name="year_level" required>
                                        <option value="">-- Select Year --</option>
                                        <?php foreach (['1st Year','2nd Year','3rd Year','4th Year'] as $yl): ?>
                                            <option value="<?php echo $yl; ?>" <?php echo ($action == 'edit' && $scholar['year_level'] == $yl) ? 'selected' : ''; ?>><?php echo $yl; ?></option>
                                        <?php endforeach; ?>
                                        <?php if ($action == 'edit' && ($scholar['year_level'] ?? '') === 'Graduate'): ?>
                                            <option value="Graduate" selected>Graduate</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>GPA</label>
                                    <input type="number" step="0.01" name="gpa" placeholder="e.g. 1.75" value="<?php echo $action == 'edit' ? $scholar['gpa'] : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Scholarship Incharge *</label>
                                    <?php
                                        $current_type = $action == 'edit' ? getScholarType($scholar) : '';
                                    ?>
                                    <select name="scholar_type" required>
                                        <option value="">-- Select Scholarship Grant --</option>
                                        <?php foreach ($scholar_type_options as $type): ?>
                                            <option value="<?php echo htmlspecialchars($type['value']); ?>" <?php echo $current_type === $type['value'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($type['label']); ?></option>
                                        <?php endforeach; ?>
                                        <?php if ($action == 'edit' && $current_type !== '' && strcasecmp($current_type, 'Caritas') !== 0 && !in_array($current_type, array_column($scholar_type_options, 'value'), true)): ?>
                                            <option value="<?php echo htmlspecialchars($current_type); ?>" selected><?php echo htmlspecialchars($current_type); ?></option>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Status</label>
                                    <?php if ($action == 'add'): ?>
                                        <input type="hidden" name="status" value="New">
                                        <input type="text" value="New" readonly style="background:#f3f4f6;">
                                    <?php else: ?>
                                        <select name="status" required>
                                            <?php if (($scholar['status'] ?? '') === 'New'): ?>
                                                <option value="New" selected>New</option>
                                            <?php endif; ?>
                                            <option value="Active" <?php echo ($scholar['status'] ?? '') == 'Active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="Inactive" <?php echo ($scholar['status'] ?? '') == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                            <option value="Graduated" <?php echo ($scholar['status'] ?? '') == 'Graduated' ? 'selected' : ''; ?>>Graduated</option>
                                        </select>
                                    <?php endif; ?>
                                </div>

                                <div class="form-section-title">Requirements Checklist</div>

                                <div class="form-group full-width">
                                    <label>Submit Requirements</label>
                                    <div id="requirements-checklist" class="checkbox-group">
                                        <p style="color:#6b7280;font-size:13px;">Select a Scholarship Incharge to load requirements.</p>
                                    </div>
                                </div>

                                <div class="form-section-title">Remarks &amp; Photo</div>

                                <div class="form-group full-width">
                                    <label>Remarks</label>
                                    <textarea name="remarks" placeholder="e.g. Scholar needs additional support in Math."><?php echo $action == 'edit' ? htmlspecialchars($scholar['remarks'] ?? '') : ''; ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label>Scholar Photo</label>
                                    <?php if ($action == 'edit' && !empty($scholar['photo']) && file_exists($scholar['photo'])): ?>
                                        <div style="margin-bottom:8px;">
                                            <img src="<?php echo htmlspecialchars($scholar['photo']); ?>" alt="Current Photo" style="width:80px;height:80px;border-radius:8px;object-fit:cover;border:2px solid #e5e7eb;">
                                        </div>
                                        <small style="color:#6b7280;font-size:12px;">Current photo. Upload a new one to replace it.</small>
                                    <?php endif; ?>
                                    <input type="file" name="photo" accept=".jpg,.jpeg,.png,.gif">
                                    <small style="color:#6b7280;font-size:12px;display:block;margin-top:4px;">Allowed: JPG, PNG, GIF</small>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="<?php echo $action == 'add' ? 'add_scholar' : 'edit_scholar'; ?>" class="btn btn-success"><?php echo $action == 'add' ? 'Add Scholar' : 'Update Scholar'; ?></button>
                                <a href="scholars.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script>
    (function() {
        const typeSelect = document.querySelector('select[name="scholar_type"]');
        const checklist = document.getElementById('requirements-checklist');
        if (!typeSelect || !checklist) return;

        const allRequirements = <?php
            $all_reqs = [];
            $r_stmt = $conn->prepare("SELECT st.name AS type_name, str.requirement FROM scholar_type_requirements str JOIN scholar_types st ON str.scholar_type_id = st.id WHERE st.year = ?" . ($brand_id > 0 ? " AND st.brand_id = ?" : "") . " ORDER BY st.name, str.id ASC");
            if ($r_stmt) {
                if ($brand_id > 0) {
                    $r_stmt->bind_param("ii", $selected_year, $brand_id);
                } else {
                    $r_stmt->bind_param("i", $selected_year);
                }
                $r_stmt->execute();
                $r_res = $r_stmt->get_result();
                while ($rr = $r_res->fetch_assoc()) {
                    $all_reqs[] = $rr;
                }
                $r_stmt->close();
            }
            echo json_encode($all_reqs);
        ?>;

        const existingReqs = <?php echo json_encode($existing_requirements); ?>;

        function renderCheckboxes(requirements) {
            const seen = {};
            const unique = requirements.filter(function(r) {
                if (seen[r.requirement]) return false;
                seen[r.requirement] = true;
                return true;
            });
            if (unique.length === 0) {
                checklist.innerHTML = '<p style="color:#6b7280;font-size:13px;">No requirements defined for this scholarship type.</p>';
                return;
            }
            checklist.innerHTML = unique.map(function(req) {
                const checked = existingReqs[req.requirement] === 1 ? 'checked' : '';
                return '<label class="checkbox-label"><input type="checkbox" name="requirements[]" value="' + req.requirement.replace(/"/g, '&quot;') + '" ' + checked + '> ' + req.requirement + '</label>';
            }).join('');
        }

        function filterByType() {
            const selected = typeSelect.value;
            if (!selected) {
                checklist.innerHTML = '<p style="color:#6b7280;font-size:13px;">Select a Scholarship Incharge to load requirements.</p>';
                return;
            }
            const matched = allRequirements.filter(function(r) {
                return r.type_name === selected;
            });
            renderCheckboxes(matched);
        }

        typeSelect.addEventListener('change', filterByType);

        if (typeSelect.value) {
            filterByType();
        } else if (Object.keys(existingReqs).length > 0) {
            const matched = allRequirements.filter(function(r) {
                return existingReqs[r.requirement] !== undefined;
            });
            renderCheckboxes(matched);
        }
    })();
    </script>
    <script>
    (function() {
        const form = document.querySelector('form');
        if (!form) return;

        function capWord(word) {
            if (word.length > 1 && word === word.toUpperCase()) return word;
            return word.charAt(0).toUpperCase() + word.slice(1).toLowerCase();
        }
        function capitalizeWords(str) {
            return str.replace(/[A-Za-z0-9Ã€-Ã¿'â€™][^\s]*/g, capWord);
        }

        const targets = form.querySelectorAll('input[type="text"], input:not([type]), textarea');
        targets.forEach(function(input) {
            if (input.readOnly) return;
            input.addEventListener('input', function() {
                const start = input.selectionStart;
                const end = input.selectionEnd;
                const caretAtEnd = start === input.value.length;
                input.value = capitalizeWords(input.value);
                if (caretAtEnd) {
                    input.selectionStart = input.selectionEnd = input.value.length;
                } else {
                    input.selectionStart = input.selectionEnd = start;
                }
            });
        });
    })();
    </script>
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