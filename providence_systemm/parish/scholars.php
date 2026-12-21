<?php
require '../config/session.php';
if (!isset($_SESSION['parish_user'])) {
    header("Location: ../auth/login_parish.php");
    exit();
}

require '../config/db.php';
require '../config/scholars_functions.php';
require '../config/pending_approvals.php';

$parish = $_SESSION['parish_name'];
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$year_range = getAcademicYearRange();
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';
$error = '';
$scholar = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $submitted_requirements = [];
    if (isset($_POST['requirements']) && is_array($_POST['requirements'])) {
        foreach ($_POST['requirements'] as $req_item) {
            if (!is_string($req_item)) continue;
            $req_item = trim($req_item);
            if ($req_item !== '') $submitted_requirements[] = $req_item;
        }
    }

    if (isset($_POST['add_scholar'])) {
        $upload_result = handlePhotoUpload($_FILES['photo'] ?? null, __DIR__ . '/../uploads/scholars/', '../uploads/scholars/');
        $photo_path = $upload_result['success'] ? $upload_result['path'] : null;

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
            'status' => $_POST['status'] ?? 'New',
            'gpa' => $_POST['gpa'] ?? '',
            'parish' => $parish,
            'birthday' => $_POST['birthday'] ?? '',
            'guardian_name' => $_POST['guardian_name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'remarks' => $_POST['remarks'] ?? '',
            'photo_path' => $photo_path,
            'requirements' => $submitted_requirements,
            'create_tuition' => true
        ];

        if (createPendingChange($conn, $parish, 'add', null, $scholar_data)) {
            logActivity($conn, 'Scholar', 'Submitted', "Submitted new scholar \"$name\" for approval", $submitted_year);
            header("Location: scholars.php?year=$submitted_year&msg=pending");
            exit();
        } else {
            $error = 'Failed to submit your change. Please try again.';
            $action = 'add';
        }
    }

    if (isset($_POST['edit_scholar'])) {
        $upload_result = handlePhotoUpload($_FILES['photo'] ?? null, __DIR__ . '/../uploads/scholars/', '../uploads/scholars/');
        $photo_path = $upload_result['success'] ? $upload_result['path'] : null;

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
            'status' => $_POST['status'] ?? 'New',
            'gpa' => $_POST['gpa'] ?? '',
            'parish' => $parish,
            'birthday' => $_POST['birthday'] ?? '',
            'guardian_name' => $_POST['guardian_name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'remarks' => $_POST['remarks'] ?? '',
            'requirements' => $submitted_requirements
        ];

        if ($photo_path) {
            $scholar_data['photo_path'] = $photo_path;
        }

        if (createPendingChange($conn, $parish, 'edit', (int)$_POST['id'], $scholar_data)) {
            logActivity($conn, 'Scholar', 'Submitted', "Submitted edit for scholar \"$name\" (#{$_POST['id']}) for approval", $submitted_year);
            header("Location: scholars.php?year=$submitted_year&msg=pending");
            exit();
        } else {
            $error = 'Failed to submit your change. Please try again.';
            $action = 'edit';
        }
    }

    if (isset($_POST['delete_scholar'])) {
        $del_scholar = getScholarById($conn, (int)$_POST['delete_scholar']);
        if ($del_scholar) {
            createPendingChange($conn, $parish, 'delete', (int)$_POST['delete_scholar'], ['name' => $del_scholar['name']]);
            logActivity($conn, 'Scholar', 'Submitted', "Submitted delete for scholar \"{$del_scholar['name']}\" ( #" . (int)$_POST['delete_scholar'] . ") for approval", $selected_year);
            header("Location: scholars.php?year=$selected_year&msg=pending");
            exit();
        } else {
            $error = 'Scholar not found.';
        }
    }
}

if ($action == 'edit' && isset($_GET['id'])) {
    $scholar = getScholarById($conn, $_GET['id']);
    if (!$scholar || $scholar['parish'] !== $parish) {
        header("Location: scholars.php?year=$selected_year&msg=notfound");
        exit();
    }
}

$scholars = getParishScholars($conn, $parish, $selected_year);
$scholar_type_options = getScholarGrantOptions($conn, $selected_year);
$filter_type = isset($_GET['scholar_type']) ? trim($_GET['scholar_type']) : (isset($_GET['type']) ? trim($_GET['type']) : '');
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$filter_semester = isset($_GET['semester']) ? trim($_GET['semester']) : '';
$filter_req = isset($_GET['req']) ? trim($_GET['req']) : '';
$pending_count = getParishPendingCount($conn, $parish);
$search_q = isset($_GET['q']) ? trim($_GET['q']) : '';
$sort_by = isset($_GET['sort']) ? trim($_GET['sort']) : 'name';
if (!in_array($sort_by, ['name', 'school', 'type'], true)) $sort_by = 'name';
$search_q_lower = strtolower($search_q);
$grouped = [];
if ($scholars && $scholars->num_rows > 0) {
    while ($row = $scholars->fetch_assoc()) {
        if ($filter_status !== 'Graduated' && ($row['status'] ?? '') === 'Graduated') continue;
        if (($filter_status !== '' && ($row['status'] ?? '') !== $filter_status)) continue;
        if ($filter_semester !== '' && ($row['semester'] ?? '') !== $filter_semester) continue;
        if (in_array($filter_req, ['complete', 'incomplete', 'none'], true)) {
            $req_check = getScholarRequirementStatus($conn, $row['id'], getScholarType($row), (int)$row['year']);
            if ($req_check['status'] !== $filter_req) continue;
        }
        if ($search_q !== '') {
            $hay = strtolower(trim(($row['name'] ?? '') . ' ' . ($row['school'] ?? '') . ' ' . getScholarType($row) . ' ' . ($row['program'] ?? '')));
            if (strpos($hay, $search_q_lower) === false) continue;
        }
        $t = getScholarType($row);
        $t = $t !== '' ? $t : 'Unassigned';
        $grouped[$t][] = $row;
    }
    foreach ($grouped as $t => $rows) {
        usort($grouped[$t], function ($a, $b) use ($sort_by) {
            if ($sort_by == 'school') return strcmp(trim($a['school'] ?? ''), trim($b['school'] ?? ''));
            if ($sort_by == 'type') return strcmp(getScholarType($a), getScholarType($b));
            return strcmp(strtolower(trim($a['name'] ?? '')), strtolower(trim($b['name'] ?? '')));
        });
    }
}

if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    require_once __DIR__ . '/../config/export_functions.php';
    $brand_id = getCurrentBrandId();

    $tuition_status = [];
    if ($brand_id > 0) {
        $t_stmt = $conn->prepare("SELECT scholar_id, payment_status FROM tuitions WHERE year = ? AND brand_id = ?");
        if ($t_stmt) $t_stmt->bind_param("ii", $selected_year, $brand_id);
    } else {
        $t_stmt = $conn->prepare("SELECT scholar_id, payment_status FROM tuitions WHERE year = ?");
        if ($t_stmt) $t_stmt->bind_param("i", $selected_year);
    }
    if ($t_stmt) {
        $t_stmt->execute();
        $t_check = $t_stmt->get_result();
        while ($t = $t_check->fetch_assoc()) {
            if (!isset($tuition_status[$t['scholar_id']])) {
                $tuition_status[$t['scholar_id']] = $t['payment_status'];
            } elseif ($tuition_status[$t['scholar_id']] == 'Unpaid') {
                $tuition_status[$t['scholar_id']] = $t['payment_status'];
            }
        }
        $t_stmt->close();
    }

    $export_groups = $grouped;
    if ($filter_type !== '') {
        $export_groups = isset($grouped[$filter_type]) ? [$filter_type => $grouped[$filter_type]] : [];
    }

    $filters = ['Parish: ' . $parish];
    if ($filter_type !== '') $filters[] = 'Scholar Type: ' . $filter_type;
    if ($filter_semester !== '') $filters[] = 'Semester: ' . $filter_semester;
    if ($filter_req !== '') $filters[] = 'Requirements: ' . ucfirst($filter_req);
    if ($filter_status !== '') $filters[] = 'Status: ' . $filter_status;
    if ($search_q !== '') $filters[] = 'Search: ' . $search_q;
    if ($filter_status === '') $filters[] = 'Scope: Active scholars (Graduated excluded)';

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
        ['label' => 'Scholar Type', 'width' => 135, 'align' => 'left'],
        ['label' => 'Sailing Amount / Semester (₱)', 'width' => 160, 'align' => 'right'],
        ['label' => 'Tuition Status', 'width' => 105, 'align' => 'center'],
        ['label' => 'Requirements', 'width' => 120, 'align' => 'center'],
        ['label' => 'GPA', 'width' => 60, 'align' => 'center'],
        ['label' => 'Birthday', 'width' => 105, 'align' => 'center'],
        ['label' => 'Guardian', 'width' => 160, 'align' => 'left'],
        ['label' => 'Email', 'width' => 180, 'align' => 'left'],
        ['label' => 'Remarks', 'width' => 220, 'align' => 'left'],
    ];

    excelExportStart(
        "Parish_Scholars_" . preg_replace('/[^A-Za-z0-9]+/', '_', $parish) . "_{$selected_year}.xls",
        'List of Scholars',
        $columns,
        [
            'sheet' => 'Parish Scholars',
            'subtitle' => $parish . '  |  School Year ' . format_school_year($selected_year),
            'filters' => $filters,
            'landscape' => true,
        ]
    );

    $count = 0;
    foreach ($export_groups as $type => $rows) {
        if (count($export_groups) > 1) {
            echo '<tr class="group-row"><td colspan="' . count($columns) . '">' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . ' (' . count($rows) . ')</td></tr>';
        }
        foreach ($rows as $row) {
            $count++;
            $scholar_type = getScholarType($row);
            $allowed_amount = getScholarGrantAmount($conn, $scholar_type, $selected_year);
            $t_status = $tuition_status[$row['id']] ?? 'N/A';
            $req_status = getScholarRequirementStatus($conn, $row['id'], $scholar_type, (int)$row['year']);
            if ($req_status['status'] === 'complete') {
                $req_label = 'Complete';
            } elseif ($req_status['status'] === 'incomplete') {
                $req_label = 'Incomplete (' . (int)$req_status['submitted_count'] . '/' . (int)$req_status['required_count'] . ')';
            } else {
                $req_label = 'N/A';
            }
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
            echo excelCell($scholar_type ?: '-', 'text', 'left');
            echo excelCell($allowed_amount, 'currency');
            echo excelCell($t_status, 'text', 'center', excelStatusClass($t_status));
            echo excelCell($req_label, 'text', 'center', excelStatusClass($req_status['status']));
            echo excelCell($row['gpa'] ?? '', 'number', 'center');
            echo excelCell($row['birthday'] ?? '', 'date');
            echo excelCell($row['guardian_name'] ?? '', 'text', 'left');
            echo excelCell($row['email'] ?? '', 'text', 'left');
            echo excelCell($row['remarks'] ?? '', 'text', 'left', 'cell-wrap');
            echo '</tr>';
        }
    }
    if ($count === 0) echo excelEmptyRow('No scholars found for this parish and the selected filters.');

    excelExportEnd('Total scholars: ' . $count . '  |  Parish: ' . $parish . '  |  School Year ' . format_school_year($selected_year));
    exit();
}

$show_scholar_form = ($action == 'add' || ($action == 'edit' && $scholar));

$all_schools = [];
$schools_result = $conn->query("SELECT DISTINCT school FROM scholars WHERE school != '' ORDER BY school ASC");
if ($schools_result) {
    while ($row = $schools_result->fetch_assoc()) {
        $all_schools[] = $row['school'];
    }
}

function format_school_year_label($year) {
    return $year . '-' . ($year + 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parish Scholars | <?php echo htmlspecialchars(systemFullName()); ?></title>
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
        .req-details summary {
            list-style: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            white-space: nowrap;
        }
        .req-details summary::-webkit-details-marker { display: none; }
        .req-details summary::after {
            content: '\f078';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 9px;
            color: #64748b;
            transition: transform 0.15s ease;
        }
        .req-details[open] summary::after { transform: rotate(180deg); }
        .req-count {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
        }
        .req-list {
            list-style: none;
            margin: 8px 0 0;
            padding: 0;
            display: grid;
            gap: 3px;
            min-width: 180px;
            font-size: 12px;
            line-height: 1.5;
        }
        .req-list li {
            display: flex;
            align-items: center;
            gap: 7px;
            color: #334155;
        }
        .req-list li i {
            width: 12px;
            text-align: center;
            font-size: 11px;
        }
        .req-list li.is-submitted i { color: #16a34a; }
        .req-list li.is-missing { color: #b91c1c; }
        .req-list li.is-missing i { color: #dc2626; }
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
    <?php $page_title = $parish . ' Scholars'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_parish.php'; ?>

        <main class="main-content">

            <div class="content-area">
                <?php
                    $print_report_title = 'List of Scholars - School Year ' . format_school_year($selected_year);
                    $print_report_meta = 'Parish: ' . $parish;
                    include __DIR__ . '/../partials/print_header.php';
                ?>
                <?php if (isset($_GET['msg']) && $_GET['msg'] == 'pending'): ?>
                    <div class="alert-info">Your change has been submitted and is now pending program officer approval.</div>
                <?php elseif (isset($_GET['msg']) && $_GET['msg'] == 'notfound'): ?>
                    <div class="alert-error">Scholar record not found or not assigned to your parish.</div>
                <?php elseif (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                    <div class="alert-success">Scholar deleted successfully.</div>
                <?php endif; ?>

                <?php if ($pending_count > 0): ?>
                    <div class="alert-info" style="margin-bottom:16px;">You have <?php echo $pending_count; ?> change<?php echo $pending_count != 1 ? 's' : ''; ?> awaiting approval from the program officer. Approved changes will appear in your scholar list.</div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($show_scholar_form): ?>
                <div class="form-container">
                    <h2><?php echo $scholar ? 'Edit Scholar' : 'Add New Scholar'; ?></h2>
                    <form method="POST" action="scholars.php?year=<?php echo $selected_year; ?>" enctype="multipart/form-data">
                        <?php if ($scholar): ?>
                            <input type="hidden" name="id" value="<?php echo $scholar['id']; ?>">
                        <?php endif; ?>
                        <div class="form-grid">

                            <div class="form-section-title">Personal Information</div>

                            <?php
                                $s_last = $s_first = $s_middle = '';
                                if ($scholar) {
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
                                <input type="number" name="age" required placeholder="e.g. 18" value="<?php echo $scholar ? htmlspecialchars($scholar['age']) : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Gender *</label>
                                <select name="gender" required>
                                    <option value="">-- Select Gender --</option>
                                    <option value="Male" <?php echo $scholar && $scholar['gender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo $scholar && $scholar['gender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Birthday</label>
                                <input type="date" name="birthday" value="<?php echo $scholar ? htmlspecialchars($scholar['birthday'] ?? '') : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Contact</label>
                                <input type="text" name="contact" placeholder="e.g. 09171234567" value="<?php echo $scholar ? htmlspecialchars($scholar['contact'] ?? '') : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Guardian's Name</label>
                                <input type="text" name="guardian_name" placeholder="e.g. Maria Dela Cruz (Mother)" value="<?php echo $scholar ? htmlspecialchars($scholar['guardian_name'] ?? '') : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" placeholder="e.g. scholar@email.com" value="<?php echo $scholar ? htmlspecialchars($scholar['email'] ?? '') : ''; ?>">
                            </div>
                            <div class="form-group full-width">
                                <label>Address</label>
                                <textarea name="address" placeholder="e.g. 123 Rizal St., Brgy. San Jose, Manila"><?php echo $scholar ? htmlspecialchars($scholar['address'] ?? '') : ''; ?></textarea>
                            </div>
                            <div class="form-group full-width">
                                <label>Parish</label>
                                <input type="text" value="<?php echo htmlspecialchars($parish); ?>" readonly style="background:#f3f4f6;">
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
                                    <option value="1st Semester" <?php echo (!$scholar || ($scholar['semester'] ?? '') == '1st Semester') ? 'selected' : ''; ?>>1st Semester</option>
                                    <option value="2nd Semester" <?php echo ($scholar && ($scholar['semester'] ?? '') == '2nd Semester') ? 'selected' : ''; ?>>2nd Semester</option>
                                </select>
                            </div>

                            <div class="form-group full-width">
                                <label>School *</label>
                                <input type="text" name="school" list="school-list" required placeholder="e.g. University of the Philippines" value="<?php echo $scholar ? htmlspecialchars($scholar['school'] ?? '') : ''; ?>">
                                <datalist id="school-list">
                                    <?php foreach ($all_schools as $s): ?>
                                        <option value="<?php echo htmlspecialchars($s); ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                            <div class="form-group">
                                <label>Program</label>
                                <input type="text" name="program" placeholder="e.g. BS Computer Science" value="<?php echo $scholar ? htmlspecialchars($scholar['program'] ?? '') : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Year Level *</label>
                                <select name="year_level" required>
                                    <option value="">-- Select Year --</option>
                                    <?php foreach (['1st Year','2nd Year','3rd Year','4th Year'] as $yl): ?>
                                        <option value="<?php echo $yl; ?>" <?php echo ($scholar && $scholar['year_level'] == $yl) ? 'selected' : ''; ?>><?php echo $yl; ?></option>
                                    <?php endforeach; ?>
                                    <?php if ($scholar && $scholar['year_level'] === 'Graduate'): ?>
                                        <option value="Graduate" selected>Graduate</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>GPA</label>
                                <input type="number" step="0.01" name="gpa" placeholder="e.g. 1.75" value="<?php echo $scholar ? htmlspecialchars($scholar['gpa'] ?? '') : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Scholarship Incharge *</label>
                                <?php
                                    $current_type = $scholar ? getScholarType($scholar) : '';
                                    $scholar_req_submitted = [];
                                    if ($scholar) {
                                        foreach (getScholarRequirements($conn, $scholar['id']) as $req => $sub) {
                                            if ((int)$sub === 1) $scholar_req_submitted[$req] = true;
                                        }
                                    }
                                    $req_map = [];
                                    foreach ($scholar_type_options as $type) {
                                        $req_map[$type['value']] = [];
                                        if (!empty($type['value'])) {
                                            foreach (getScholarTypeRequirements($conn, $type['value'], $selected_year) as $r) {
                                                $req_map[$type['value']][] = [
                                                    'category' => $r['category'] ?? '',
                                                    'requirement' => $r['requirement'],
                                                    'checked' => isset($scholar_req_submitted[$r['requirement']])
                                                ];
                                            }
                                        }
                                    }
                                    if ($scholar && $current_type !== '' && !isset($req_map[$current_type])) {
                                        $req_map[$current_type] = [];
                                        foreach (getScholarTypeRequirements($conn, $current_type, $selected_year) as $r) {
                                            $req_map[$current_type][] = [
                                                'category' => $r['category'] ?? '',
                                                'requirement' => $r['requirement'],
                                                'checked' => isset($scholar_req_submitted[$r['requirement']])
                                            ];
                                        }
                                    }
                                ?>
                                <select name="scholar_type" id="scholar_type" required>
                                    <option value="">-- Select Scholarship Grant --</option>
                                    <?php foreach ($scholar_type_options as $type): ?>
                                        <option value="<?php echo htmlspecialchars($type['value']); ?>" <?php echo $current_type === $type['value'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($type['label']); ?></option>
                                    <?php endforeach; ?>
                                    <?php if ($scholar && $current_type !== '' && strcasecmp($current_type, 'Caritas') !== 0 && !in_array($current_type, array_column($scholar_type_options, 'value'), true)): ?>
                                        <option value="<?php echo htmlspecialchars($current_type); ?>" selected><?php echo htmlspecialchars($current_type); ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Status</label>
                                <?php if (!$scholar): ?>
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
                                <textarea name="remarks" placeholder="e.g. Scholar needs additional support in Math."><?php echo $scholar ? htmlspecialchars($scholar['remarks'] ?? '') : ''; ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Scholar Photo</label>
                                <?php if ($scholar && !empty($scholar['photo']) && file_exists($scholar['photo'])): ?>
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
                            <button type="submit" name="<?php echo $scholar ? 'edit_scholar' : 'add_scholar'; ?>" class="btn btn-success"><?php echo $scholar ? 'Update Scholar' : 'Add Scholar'; ?></button>
                            <a href="scholars.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
                <script>
                (function () {
                    const typeSelect = document.getElementById('scholar_type');
                    const checklist = document.getElementById('requirements-checklist');
                    if (!typeSelect || !checklist) return;

                    const reqMap = <?php echo json_encode($req_map); ?>;

                    function escapeHtml(value) {
                        return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                    }

                    function renderCheckboxes(requirements) {
                        if (!requirements || requirements.length === 0) {
                            checklist.innerHTML = '<p style="color:#6b7280;font-size:13px;">No requirements defined for this scholarship type.</p>';
                            return;
                        }
                        checklist.innerHTML = requirements.map(function (req) {
                            const checked = req.checked ? 'checked' : '';
                            return '<label class="checkbox-label"><input type="checkbox" name="requirements[]" value="' + escapeHtml(req.requirement) + '" ' + checked + '> ' + escapeHtml(req.requirement) + '</label>';
                        }).join('');
                    }

                    function filterByType() {
                        const selected = typeSelect.value;
                        if (!selected) {
                            checklist.innerHTML = '<p style="color:#6b7280;font-size:13px;">Select a Scholarship Incharge to load requirements.</p>';
                            return;
                        }
                        renderCheckboxes(reqMap[selected] || []);
                    }

                    typeSelect.addEventListener('change', filterByType);
                    filterByType();
                })();
                (function () {
                    const form = document.querySelector('.form-container form');
                    if (!form) return;

                    function capWord(word) {
                        if (word.length > 1 && word === word.toUpperCase()) return word;
                        return word.charAt(0).toUpperCase() + word.slice(1).toLowerCase();
                    }
                    function capitalizeWords(str) {
                        return str.replace(/[A-Za-z0-9][^\s]*/g, capWord);
                    }

                    const targets = form.querySelectorAll('input[type="text"], input:not([type]), textarea');
                    targets.forEach(function (input) {
                        if (input.readOnly) return;
                        input.addEventListener('input', function () {
                            const start = input.selectionStart;
                            const end = input.selectionEnd;
                            const caretAtEnd = start === input.value.length;
                            input.value = capitalizeWords(input.value);
                            if (caretAtEnd) {
                                input.selectionStart = input.selectionEnd = input.value.length;
                            } else {
                                input.selectionStart = start;
                                input.selectionEnd = end;
                            }
                        });
                    });
                })();
                </script>
                <?php else: ?>

                <div class="table-container">
                    <?php
                        $active_filters = array();
                        if ($filter_type !== '') $active_filters[] = $filter_type;
                        if ($filter_semester !== '') $active_filters[] = $filter_semester;
                        if ($filter_req !== '') $active_filters[] = ucfirst($filter_req) . ' requirements';
                        if ($filter_status !== '') $active_filters[] = $filter_status;
                        if ($search_q !== '') $active_filters[] = 'Search: ' . $search_q;
                    ?>
                    <div class="table-header">
                        <div class="table-header-info">
                            <h2>Scholar List</h2>
                            <?php if (!empty($active_filters)): ?>
                                <p class="filter-summary">
                                    <span class="filter-label">Showing:</span>
                                    <span class="filter-value"><?php echo htmlspecialchars(implode(' · ', $active_filters)); ?></span>
                                    <a href="scholars.php?year=<?php echo $selected_year; ?>" class="filter-clear">Clear</a>
                                </p>
                            <?php else: ?>
                                <p class="filter-summary">Showing only your parish scholars</p>
                            <?php endif; ?>
                        </div>
                        <div class="table-header-actions">
                            <a href="scholars.php?export=excel&amp;year=<?php echo $selected_year; ?>&amp;scholar_type=<?php echo urlencode($filter_type); ?>&amp;semester=<?php echo urlencode($filter_semester); ?>&amp;req=<?php echo urlencode($filter_req); ?>&amp;status=<?php echo urlencode($filter_status); ?>&amp;q=<?php echo urlencode($search_q); ?>&amp;sort=<?php echo urlencode($sort_by); ?>" class="btn btn-success">&#9654; Export Excel</a>
                            <a href="scholars.php?action=add&year=<?php echo $selected_year; ?>" class="btn btn-primary">+ Add New Scholar</a>
                        </div>
                    </div>
                    <div class="scholars-toolbar">
                        <form method="GET" action="scholars.php" class="scholars-filter-form">
                            <input type="hidden" name="year" value="<?php echo $selected_year; ?>">
                            <div class="scholars-filter-options">
                                <div class="scholars-filter-group">
                                    <label for="grantFilter">Scholarship Grant</label>
                                    <select id="grantFilter" name="scholar_type" onchange="this.form.submit()">
                                        <option value="">All Grants</option>
                                        <?php foreach ($scholar_type_options as $type): ?>
                                            <option value="<?php echo htmlspecialchars($type['value']); ?>" <?php echo $filter_type === $type['value'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($type['label']); ?></option>
                                        <?php endforeach; ?>
                                        <?php if ($filter_type && !in_array($filter_type, array_column($scholar_type_options, 'value'), true)): ?>
                                            <option value="<?php echo htmlspecialchars($filter_type); ?>" selected><?php echo htmlspecialchars($filter_type); ?></option>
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
                                    <input type="text" id="searchFilter" name="q" placeholder="Name, school, incharge, program..." value="<?php echo htmlspecialchars($search_q); ?>">
                                </div>
                                <div class="scholars-filter-group" style="flex:0 1 180px;max-width:180px;">
                                    <label for="sortFilter">Sort By</label>
                                    <select id="sortFilter" name="sort">
                                        <option value="name" <?php echo $sort_by == 'name' ? 'selected' : ''; ?>>Name</option>
                                        <option value="school" <?php echo $sort_by == 'school' ? 'selected' : ''; ?>>School</option>
                                        <option value="type" <?php echo $sort_by == 'type' ? 'selected' : ''; ?>>Type</option>
                                    </select>
                                </div>
                                <div class="scholars-filter-actions">
                                    <button type="submit" class="btn btn-secondary">Search</button>
                                    <?php if ($filter_type || $filter_semester || $filter_req !== '' || $filter_status !== '' || $search_q !== ''): ?>
                                        <a href="scholars.php?year=<?php echo $selected_year; ?>" class="btn btn-sm btn-secondary">Clear Filters</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                    <?php
                        $view_groups = $grouped;
                        if ($filter_type !== '') {
                            $view_groups = isset($grouped[$filter_type]) ? [$filter_type => $grouped[$filter_type]] : [];
                        }
                    ?>
                    <?php if (empty($view_groups)): ?>
                        <div class="empty-state" style="padding:32px 24px;text-align:center;color:#64748b;"><?php if ($search_q !== ''): ?>No scholars match your search.<?php elseif ($filter_status !== ''): ?>No scholars with the status "<?php echo htmlspecialchars($filter_status); ?>" for your parish this year.<?php elseif ($filter_type !== ''): ?>No scholars of this type for your parish this year.<?php elseif ($filter_semester !== ''): ?>No scholars in the <?php echo htmlspecialchars($filter_semester); ?> for your parish this year.<?php elseif ($filter_req !== ''): ?>No scholars with <?php echo htmlspecialchars($filter_req); ?> requirements for your parish this year.<?php else: ?>No scholars assigned to your parish for this year.<?php endif; ?></div>
                    <?php else: ?>
                        <?php foreach ($view_groups as $type => $rows): ?>
                            <div class="table-header" style="border-top:1px solid #f1f5f9;background:#f0fdf4;padding:12px 24px;">
                                <h2 style="color:var(--primary,#008000);font-size:15px;"><?php echo htmlspecialchars($type); ?></h2>
                                <span style="color:var(--primary,#008000);font-size:13px;"><?php echo count($rows); ?> scholar<?php echo count($rows) != 1 ? 's' : ''; ?></span>
                            </div>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>School</th>
                                        <th>Scholar Type</th>
                                        <th style="text-align:center;">Sailing Amount (per semester)</th>
                                        <th>Requirements</th>
                                        <th class="actions-col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['school']); ?></td>
                                        <td><span class="status-badge"><?php echo htmlspecialchars(getScholarType($row) ?: '-'); ?></span></td>
                                        <td style="text-align:center;"><?php 
                                            $display_scholar_type = getScholarType($row);
                                            $allowed_amount = getScholarGrantAmount($conn, $display_scholar_type, $selected_year);
                                            $allowed = $allowed_amount !== null ? '₱' . number_format($allowed_amount, 2) : '-';
                                            echo $allowed;
                                        ?></td>
                                        <td><?php
                                            $req_status = getScholarRequirementStatus($conn, $row['id'], getScholarType($row), (int)$selected_year);
                                            $submitted_names = array_fill_keys($req_status['submitted'], true);
                                        ?>
                                            <?php if ($req_status['status'] === 'complete'): ?>
                                                <details class="req-details">
                                                    <summary>
                                                        <span class="status-badge status-active">Complete</span>
                                                        <span class="req-count"><?php echo (int)$req_status['submitted_count']; ?>/<?php echo (int)$req_status['required_count']; ?></span>
                                                    </summary>
                                                    <ul class="req-list">
                                                        <?php foreach ($req_status['required'] as $req_name): ?>
                                                            <li class="is-submitted"><i class="fa fa-circle-check"></i><?php echo htmlspecialchars($req_name); ?></li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </details>
                                            <?php elseif ($req_status['status'] === 'incomplete'): ?>
                                                <details class="req-details">
                                                    <summary>
                                                        <span class="status-badge status-incomplete">Incomplete</span>
                                                        <span class="req-count"><?php echo (int)$req_status['submitted_count']; ?>/<?php echo (int)$req_status['required_count']; ?></span>
                                                    </summary>
                                                    <ul class="req-list">
                                                        <?php foreach ($req_status['required'] as $req_name): ?>
                                                            <?php $is_submitted = isset($submitted_names[$req_name]); ?>
                                                            <li class="<?php echo $is_submitted ? 'is-submitted' : 'is-missing'; ?>">
                                                                <i class="fa <?php echo $is_submitted ? 'fa-circle-check' : 'fa-circle-xmark'; ?>"></i><?php echo htmlspecialchars($req_name); ?>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </details>
                                            <?php else: ?>
                                                <span class="status-badge status-cancelled" title="No requirements configured for this scholar type">N/A</span>
                                            <?php endif; ?></td>
                                        <td class="actions">
                                            <div class="actions-menu">
                                                <button type="button" class="actions-toggle" aria-haspopup="true" aria-expanded="false" aria-label="Actions" onclick="toggleActionsMenu(this, event)"><i class="fa fa-ellipsis-vertical"></i></button>
                                                <div class="actions-dropdown">
                                                    <a href="scholars.php?action=edit&id=<?php echo $row['id']; ?>&year=<?php echo $selected_year; ?>" class="actions-item"><i class="fa fa-pen"></i> Edit</a>
                                                    <form method="POST" action="scholars.php?year=<?php echo $selected_year; ?>" onsubmit="return confirm('Delete this scholar? This cannot be undone.');">
                                                        <input type="hidden" name="delete_scholar" value="<?php echo $row['id']; ?>">
                                                        <button type="submit" class="actions-item actions-item-danger"><i class="fa fa-trash"></i> Delete</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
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