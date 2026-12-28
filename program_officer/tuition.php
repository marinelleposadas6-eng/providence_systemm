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
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$preselect_scholar = isset($_GET['scholar']) ? (int)$_GET['scholar'] : 0;
$message = '';
$error = '';

function getScholarAllowedAmount($conn, $scholar_id, $year) {
    $result = ['allowed_amount' => null, 'scholar_type' => '', 'scholar_exists' => false];
    if ($scholar_id <= 0) {
        return $result;
    }

    $stmt = $conn->prepare("SELECT scholar_type FROM scholars WHERE id = ?");
    $stmt->bind_param("i", $scholar_id);
    $stmt->execute();
    $scholar_res = $stmt->get_result();
    if ($scholar = $scholar_res->fetch_assoc()) {
        $result['scholar_exists'] = true;
        $result['scholar_type'] = $scholar['scholar_type'] ?? '';
        if ($result['scholar_type'] !== '') {
            $allowed_amount = getScholarGrantAmount($conn, $result['scholar_type'], $year);
            if ($allowed_amount !== null) {
                $result['allowed_amount'] = (float)$allowed_amount;
            }
        }
    }
    $stmt->close();
    return $result;
}

function tuitionUsedAmount($conn, $scholar_id, $year, $semester, $exclude_id = 0) {
    $semester = trim((string)$semester);
    if ($exclude_id > 0) {
        $stmt = $conn->prepare("SELECT COALESCE(SUM(amount_paid),0) AS used FROM tuitions WHERE scholar_id = ? AND year = ? AND semester = ? AND id != ?");
        $stmt->bind_param("iisi", $scholar_id, $year, $semester, $exclude_id);
    } else {
        $stmt = $conn->prepare("SELECT COALESCE(SUM(amount_paid),0) AS used FROM tuitions WHERE scholar_id = ? AND year = ? AND semester = ?");
        $stmt->bind_param("iis", $scholar_id, $year, $semester);
    }
    $used = 0.0;
    if ($stmt) {
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            $used = (float)$row['used'];
        }
        $stmt->close();
    }
    return $used;
}

function tuitionSubmissionError($allowed_info, $year, $semester, $tuition, $total, $paid, $used_amount) {
    $paid = round((float)$paid, 2);
    $total = round((float)$total, 2);
    $tuition = round((float)$tuition, 2);
    $used_amount = round((float)$used_amount, 2);
    $semester = trim((string)$semester);
    $semester_label = $semester !== '' ? $semester : 'the selected semester';

    if ($paid < 0) {
        return "Amount paid cannot be negative. Please enter zero or a positive amount.";
    }
    if (!$allowed_info['scholar_exists']) {
        return "Please select a valid scholar before saving this record.";
    }
    if ($allowed_info['allowed_amount'] === null) {
        return "No grant (sailing amount) is configured for this scholar's scholarship type, so there is no tuition amount to record. Please set the sailing amount in Scholar Settings first.";
    }

    $allowed = round((float)$allowed_info['allowed_amount'], 2);

    if ($paid > $total + 0.001) {
        return "Amount paid cannot exceed this semester's grant of \u{20B1}" . number_format($total, 2) . ".";
    }

    if ($paid > $total) {
        $paid = $total;
    }

    $grant_applied = $paid;
    if (($used_amount + $grant_applied) > $allowed + 0.001) {
        return "This scholar has already received \u{20B1}" . number_format($used_amount, 2) . " of their \u{20B1}" . number_format($allowed, 2) . " grant for " . $semester_label . " of " . format_school_year($year) . ". Adding \u{20B1}" . number_format($grant_applied, 2) . " would exceed this semester's limit.";
    }
    return '';
}

$UPLOADS_DIR = realpath(__DIR__ . '/../uploads/receipts');
if (!$UPLOADS_DIR) {
    mkdir(__DIR__ . '/../uploads/receipts', 0777, true);
    $UPLOADS_DIR = realpath(__DIR__ . '/../uploads/receipts');
}

function handlePaymentImageUpload($field, $prefix) {
    global $UPLOADS_DIR, $error;
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        $error = "There was an error uploading the image for " . str_replace('_', ' ', $field) . ". Please try again.";
        return false;
    }
    if ($_FILES[$field]['size'] > 8 * 1024 * 1024) {
        $error = "The uploaded image for " . str_replace('_', ' ', $field) . " is too large (maximum 8MB).";
        return false;
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES[$field]['tmp_name']);
    if (!isset($allowed[$mime])) {
        $error = "Only JPG, PNG, GIF, or WEBP images are allowed for " . str_replace('_', ' ', $field) . ".";
        return false;
    }
    $name = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $dest = rtrim($UPLOADS_DIR, '/\\') . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dest)) {
        $error = "Failed to save the uploaded image for " . str_replace('_', ' ', $field) . ".";
        return false;
    }
    return 'uploads/receipts/' . $name;
}

function deleteStoredImage($relative_path) {
    if ($relative_path) {
        @unlink(dirname(__DIR__) . DIRECTORY_SEPARATOR . $relative_path);
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_tuition'])) {
        $scholar_id = (int)$_POST['scholar_id'];
        $school_year = !empty($_POST['school_year']) ? (int)$_POST['school_year'] : $selected_year;
        $semester = $_POST['semester'];

        $allowed_info = getScholarAllowedAmount($conn, $scholar_id, $selected_year);
        $tuition = $allowed_info['allowed_amount'] !== null ? (float)$allowed_info['allowed_amount'] : 0;
        $misc = 0;
        $total = $tuition;

        $paid = isset($_POST['amount_paid']) && $_POST['amount_paid'] !== '' ? (float)$_POST['amount_paid'] : 0;
        $semester = in_array($_POST['semester'] ?? '', ['1st Semester', '2nd Semester', 'Summer'], true) ? $_POST['semester'] : '';
        if ($semester === '') {
            $error = "Please select a valid semester.";
        }
        $balance = max(0, $total - $paid);

        if ($paid >= $total && $total > 0) {
            $pay_status = 'Paid';
            $balance = 0;
        } elseif ($paid > 0) {
            $pay_status = 'Partial';
        } else {
            $pay_status = 'Unpaid';
        }

        $date_paid_val = !empty($_POST['date_paid']) ? $_POST['date_paid'] : null;
        $remarks = trim($_POST['remarks'] ?? '');

        $payment_method = isset($_POST['payment_method']) && $_POST['payment_method'] == 'Check' ? 'Check' : 'Cash';
        $or_number = trim($_POST['or_number'] ?? '');
        $or_number = $or_number !== '' ? $or_number : null;
        $check_number = trim($_POST['check_number'] ?? '');
        $check_number = ($payment_method == 'Check' && $check_number !== '') ? $check_number : null;
        $check_image = null;
        $cash_receipt_image = null;

        if (!$error) {
            $used_amount = tuitionUsedAmount($conn, $scholar_id, $selected_year, $semester);
            $error = tuitionSubmissionError($allowed_info, $selected_year, $semester, $tuition, $total, $paid, $used_amount);
        }

        if (!$error) {
            $check_image = handlePaymentImageUpload('check_image', 'check' . $scholar_id);
            if ($error) {
                $check_image = null;
            } else {
                $cash_receipt_image = handlePaymentImageUpload('cash_receipt_image', 'cash' . $scholar_id);
                if ($error) {
                    $cash_receipt_image = null;
                }
            }
        }

        if (!$error) {
            $current_officer = $_SESSION['username'] ?? '';
            $stmt = $conn->prepare("INSERT INTO tuitions (brand_id, scholar_id, school_year, semester, tuition_fee, miscellaneous_fee, total_fee, amount_paid, balance, payment_status, date_paid, remarks, year, created_by, payment_method, or_number, check_number, check_image, cash_receipt_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                $error = "Failed to prepare the tuition record. Please try again.";
            } else {
                $stmt->bind_param("iiisdddddsssissssss", $brand_id, $scholar_id, $school_year, $semester, $tuition, $misc, $total, $paid, $balance, $pay_status, $date_paid_val, $remarks, $selected_year, $current_officer, $payment_method, $or_number, $check_number, $check_image, $cash_receipt_image);
                if ($stmt->execute()) {
                    logActivity($conn, 'Tuition', 'Added', "Added tuition for scholar #$scholar_id - ₱" . number_format($paid, 2) . " ($payment_method)", $selected_year);
                    $new_id = $stmt->insert_id;
                    $stmt->close();
                    header("Location: tuition.php?year=$selected_year&msg=added");
                    exit();
                } else {
                    if ($check_image) deleteStoredImage($check_image);
                    if ($cash_receipt_image) deleteStoredImage($cash_receipt_image);
                    $error = "Failed to add tuition record. Please check your input and try again.";
                }
                $stmt->close();
            }
        }
    }

    if (isset($_POST['edit_tuition'])) {
        $id = (int)$_POST['id'];
        $scholar_id = (int)$_POST['scholar_id'];
        $school_year = !empty($_POST['school_year']) ? (int)$_POST['school_year'] : $selected_year;
        $semester = $_POST['semester'];

        $allowed_info = getScholarAllowedAmount($conn, $scholar_id, $selected_year);
        $tuition = $allowed_info['allowed_amount'] !== null ? (float)$allowed_info['allowed_amount'] : 0;
        $misc = 0;
        $total = $tuition;

        $paid = isset($_POST['amount_paid']) && $_POST['amount_paid'] !== '' ? (float)$_POST['amount_paid'] : 0;
        $semester = in_array($_POST['semester'] ?? '', ['1st Semester', '2nd Semester', 'Summer'], true) ? $_POST['semester'] : '';
        if ($semester === '') {
            $error = "Please select a valid semester.";
        }
        $balance = max(0, $total - $paid);

        if ($paid >= $total && $total > 0) {
            $pay_status = 'Paid';
            $balance = 0;
        } elseif ($paid > 0) {
            $pay_status = 'Partial';
        } else {
            $pay_status = 'Unpaid';
        }

        $date_paid_val = !empty($_POST['date_paid']) ? $_POST['date_paid'] : null;
        $remarks = trim($_POST['remarks'] ?? '');

        $payment_method = isset($_POST['payment_method']) && $_POST['payment_method'] == 'Check' ? 'Check' : 'Cash';
        $or_number = trim($_POST['or_number'] ?? '');
        $or_number = $or_number !== '' ? $or_number : null;
        $check_number = trim($_POST['check_number'] ?? '');
        $check_number = ($payment_method == 'Check' && $check_number !== '') ? $check_number : null;

        $existing = ['check_image' => null, 'cash_receipt_image' => null];
        $ex_res = $conn->query("SELECT check_image, cash_receipt_image FROM tuitions WHERE id = " . (int)$id);
        if ($ex_res && $ex_row = $ex_res->fetch_assoc()) {
            $existing['check_image'] = $ex_row['check_image'];
            $existing['cash_receipt_image'] = $ex_row['cash_receipt_image'];
        }
        $check_image = $existing['check_image'];
        $cash_receipt_image = $existing['cash_receipt_image'];

        if (!$error) {
            $up = handlePaymentImageUpload('check_image', 'check' . $scholar_id);
            if ($up === false) {
                $check_image = null;
            } elseif ($up !== null) {
                deleteStoredImage($existing['check_image']);
                $check_image = $up;
            }
            if (!$error) {
                $up2 = handlePaymentImageUpload('cash_receipt_image', 'cash' . $scholar_id);
                if ($up2 === false) {
                    $cash_receipt_image = null;
                } elseif ($up2 !== null) {
                    deleteStoredImage($existing['cash_receipt_image']);
                    $cash_receipt_image = $up2;
                }
            }
        }

        if (!$error) {
            if (isset($_POST['remove_check_image'])) {
                deleteStoredImage($check_image);
                $check_image = null;
            }
            if (isset($_POST['remove_cash_receipt_image'])) {
                deleteStoredImage($cash_receipt_image);
                $cash_receipt_image = null;
            }
        }

        if (!$error) {
            $used_amount = tuitionUsedAmount($conn, $scholar_id, $selected_year, $semester, $id);
            $error = tuitionSubmissionError($allowed_info, $selected_year, $semester, $tuition, $total, $paid, $used_amount);
        }

        if (!$error) {
            $current_officer = $_SESSION['username'] ?? '';
            $stmt = $conn->prepare("UPDATE tuitions SET scholar_id=?, school_year=?, semester=?, tuition_fee=?, miscellaneous_fee=?, total_fee=?, amount_paid=?, balance=?, payment_status=?, date_paid=?, remarks=?, updated_by=?, payment_method=?, or_number=?, check_number=?, check_image=?, cash_receipt_image=? WHERE id=?");
            if (!$stmt) {
                $error = "Failed to prepare the tuition update. Please try again.";
            } else {
                $stmt->bind_param("iisdddddsssssssssi", $scholar_id, $school_year, $semester, $tuition, $misc, $total, $paid, $balance, $pay_status, $date_paid_val, $remarks, $current_officer, $payment_method, $or_number, $check_number, $check_image, $cash_receipt_image, $id);
                if ($stmt->execute()) {
                    logActivity($conn, 'Tuition', 'Updated', "Updated tuition record #$id to ₱" . number_format($paid, 2) . " ($payment_method)", $selected_year);
                    header("Location: tuition.php?year=$selected_year&msg=updated");
                    exit();
                } else {
                    $error = "Failed to update tuition record. Please check your input and try again.";
                }
                $stmt->close();
            }
        }
    }

    if (isset($_POST['delete_tuition'])) {
        $id = (int)$_POST['delete_tuition'];
        $chk = $conn->query("SELECT scholar_id, amount_paid, check_image, cash_receipt_image FROM tuitions WHERE id = $id");
        $del_info = $chk ? $chk->fetch_assoc() : null;
        if ($del_info) {
            deleteStoredImage($del_info['check_image']);
            deleteStoredImage($del_info['cash_receipt_image']);
        }
        $stmt = $conn->prepare("DELETE FROM tuitions WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        logActivity($conn, 'Tuition', 'Deleted', "Deleted tuition record #$id" . ($del_info ? " for scholar #{$del_info['scholar_id']} (₱" . number_format($del_info['amount_paid'], 2) . ")" : ''), $selected_year);
        header("Location: tuition.php?year=$selected_year&msg=deleted");
        exit();
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'added') $message = 'Tuition record added successfully!';
    if ($_GET['msg'] == 'updated') $message = 'Tuition record updated successfully!';
    if ($_GET['msg'] == 'deleted') $message = 'Tuition record deleted successfully!';
}

$tuitions = $conn->query("SELECT t.*, s.name as scholar_name, s.school as scholar_school, s.scholar_type as scholar_type, COALESCE(NULLIF(o.full_name,''), o.username) as entered_by, COALESCE(NULLIF(o2.full_name,''), o2.username) as updated_by_name FROM tuitions t LEFT JOIN scholars s ON t.scholar_id = s.id LEFT JOIN program_officers o ON o.username = t.created_by LEFT JOIN program_officers o2 ON o2.username = t.updated_by WHERE t.year = $selected_year AND t.brand_id = $brand_id ORDER BY t.created_at DESC");
$tui_count = $tuitions ? $tuitions->num_rows : 0;

$scholar_type_limits = [];
$type_limits = $conn->query("SELECT name, grant_amount FROM scholar_types WHERE year = $selected_year AND brand_id = $brand_id");
if ($type_limits) {
    while ($row = $type_limits->fetch_assoc()) {
        $type_name = trim($row['name'] ?: '');
        if ($type_name !== '') {
            $scholar_type_limits[$type_name] = (float)$row['grant_amount'];
        }
    }
}
if (empty($scholar_type_limits)) {
    foreach (getScholarGrantOptions($conn, $selected_year) as $opt) {
        $scholar_type_limits[$opt['value']] = (float)$opt['grant_amount'];
    }
}

$scholars_result = $conn->query("SELECT id, name, scholar_type, semester FROM scholars WHERE year = $selected_year AND brand_id = $brand_id ORDER BY name ASC");
$scholars = [];
if ($scholars_result) {
    while ($row = $scholars_result->fetch_assoc()) {
        $scholars[] = $row;
    }
}

$used_by_semester = [];
$used_res = $conn->query("SELECT scholar_id, semester, COALESCE(SUM(amount_paid),0) AS used FROM tuitions WHERE year = $selected_year AND brand_id = $brand_id GROUP BY scholar_id, semester");
if ($used_res) {
    while ($r = $used_res->fetch_assoc()) {
        $used_scholar_id = (int)$r['scholar_id'];
        if (!isset($used_by_semester[$used_scholar_id])) {
            $used_by_semester[$used_scholar_id] = [];
        }
        $used_by_semester[$used_scholar_id][(string)$r['semester']] = (float)$r['used'];
    }
}

$scholars2 = [];
$edit_scholar_type = '';
$edit_allowed_amount = null;

if ($action == 'edit') {
    if (!isset($_GET['id'])) {
        header("Location: tuition.php?year=$selected_year");
        exit();
    }
    $id = (int)$_GET['id'];
    $result = $conn->query("SELECT * FROM tuitions WHERE id = $id");
    $tui = $result ? $result->fetch_assoc() : null;
    if (!$tui) {
        header("Location: tuition.php?year=$selected_year");
        exit();
    }
    $scholars_result2 = $conn->query("SELECT id, name, scholar_type, semester FROM scholars WHERE year = $selected_year AND brand_id = $brand_id ORDER BY name ASC");
    if ($scholars_result2) {
        while ($row = $scholars_result2->fetch_assoc()) {
            $scholars2[] = $row;
        }
    }
    if ($tui['scholar_id']) {
        $allowed = getScholarAllowedAmount($conn, $tui['scholar_id'], $selected_year);
        $edit_scholar_type = $allowed['scholar_type'];
        $edit_allowed_amount = $allowed['allowed_amount'];
    }
}

// Export to Excel
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    require_once __DIR__ . '/../app/2fa/bootstrap.php';
    tfa_require_export();
    require_once __DIR__ . '/../config/export_functions.php';

    $export_stmt = $conn->prepare("SELECT t.*, s.name as scholar_name, s.school as scholar_school, s.scholar_type as scholar_type, COALESCE(NULLIF(o.full_name,''), o.username) as entered_by, COALESCE(NULLIF(o2.full_name,''), o2.username) as updated_by_name FROM tuitions t LEFT JOIN scholars s ON t.scholar_id = s.id LEFT JOIN program_officers o ON o.username = t.created_by LEFT JOIN program_officers o2 ON o2.username = t.updated_by WHERE t.year = ? AND t.brand_id = ? ORDER BY t.created_at DESC");
    $export_rows = null;
    if ($export_stmt) {
        $export_stmt->bind_param("ii", $selected_year, $brand_id);
        $export_stmt->execute();
        $export_rows = $export_stmt->get_result();
    }

    $columns = [
        ['label' => 'Scholar Name', 'width' => 190, 'align' => 'left'],
        ['label' => 'Scholarship Incharge', 'width' => 135, 'align' => 'left'],
        ['label' => 'School Year', 'width' => 100, 'align' => 'center'],
        ['label' => 'Semester', 'width' => 95, 'align' => 'center'],
        ['label' => 'School', 'width' => 170, 'align' => 'left'],
        ['label' => 'Tuition Fee (₱)', 'width' => 115, 'align' => 'right'],
        ['label' => 'Sailing Amount / Semester (₱)', 'width' => 160, 'align' => 'right'],
        ['label' => 'Total (₱)', 'width' => 115, 'align' => 'right'],
        ['label' => 'Amount Paid (₱)', 'width' => 120, 'align' => 'right'],
        ['label' => 'Balance (₱)', 'width' => 115, 'align' => 'right'],
        ['label' => 'Payment Status', 'width' => 105, 'align' => 'center'],
        ['label' => 'Date Paid', 'width' => 105, 'align' => 'center'],
        ['label' => 'Entered By', 'width' => 150, 'align' => 'left'],
        ['label' => 'Remarks', 'width' => 220, 'align' => 'left'],
    ];

    excelExportStart(
        "Tuition_Report_$selected_year.xls",
        'Tuition Report',
        $columns,
        [
            'sheet' => 'Tuition',
            'subtitle' => 'Year ' . $selected_year,
            'filters' => ['Year: ' . $selected_year],
            'landscape' => true,
        ]
    );

    $count = 0;
    $sum_tuition = 0;
    $sum_total = 0;
    $sum_paid = 0;
    $sum_balance = 0;
    if ($export_rows) {
        while ($row = $export_rows->fetch_assoc()) {
            $count++;
            $s_type = trim($row['scholar_type'] ?? '');
            $sailing_amount = ($s_type !== '' && isset($scholar_type_limits[$s_type])) ? $scholar_type_limits[$s_type] : null;
            $t_total = (float)$row['total_fee'];
            $t_paid = (float)$row['amount_paid'];
            $balance = max(0, $t_total - $t_paid);
            if ($t_total > 0 && $t_paid >= $t_total) {
                $t_status = 'Paid';
            } elseif ($t_paid > 0) {
                $t_status = 'Partial';
            } else {
                $t_status = 'Unpaid';
            }
            $sum_tuition += (float)$row['tuition_fee'];
            $sum_total += $t_total;
            $sum_paid += $t_paid;
            $sum_balance += $balance;

            echo '<tr' . (($count % 2 === 0) ? ' class="row-alt"' : '') . '>';
            echo excelCell($row['scholar_name'] ?? '', 'text', 'left', 'cell-name');
            echo excelCell($s_type !== '' ? $s_type : 'Not assigned', 'text', 'left');
            echo excelCell(format_school_year((int)$row['school_year']), 'text', 'center');
            echo excelCell($row['semester'] ?? '', 'text', 'center');
            echo excelCell($row['scholar_school'] ?? '', 'text', 'left');
            echo excelCell($row['tuition_fee'] ?? 0, 'currency');
            echo $sailing_amount !== null ? excelCell($sailing_amount, 'currency') : excelCell('Not configured', 'text', 'right');
            echo excelCell($row['total_fee'] ?? 0, 'currency');
            echo excelCell($row['amount_paid'] ?? 0, 'currency');
            echo excelCell($balance, 'currency');
            echo excelCell($t_status, 'text', 'center', excelStatusClass($t_status));
            echo excelCell($row['date_paid'] ?? '', 'date');
            $entered_by = $row['entered_by'] ?? '';
            if (!empty($row['updated_by_name']) && $row['updated_by_name'] !== $entered_by) {
                $entered_by .= ' (edited by ' . $row['updated_by_name'] . ')';
            }
            echo excelCell($entered_by, 'text', 'left');
            echo excelCell($row['remarks'] ?? '', 'text', 'left', 'cell-wrap');
            echo '</tr>';
        }
    }

    if ($count === 0) echo excelEmptyRow('No tuition records found for the selected year.');

    if ($count > 0) {
        echo '<tr class="total-row">';
        echo '<td colspan="5">TOTALS (' . $count . ' record' . ($count === 1 ? '' : 's') . ')</td>';
        echo excelCell($sum_tuition, 'currency');
        echo '<td></td>';
        echo excelCell($sum_total, 'currency');
        echo excelCell($sum_paid, 'currency');
        echo excelCell($sum_balance, 'currency');
        echo '<td colspan="4"></td>';
        echo '</tr>';
    }

    excelExportEnd('Total records: ' . $count . '  |  Year ' . $selected_year);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tuition | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    </head>
<body>
    <?php $page_title = 'Tuition'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
        <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>

        <main class="main-content">

            <div class="content-area">
                <?php
                    $print_report_title = 'Tuition Report - School Year ' . format_school_year($selected_year);
                    $print_report_meta = 'Scholarship Financial Records';
                    include __DIR__ . '/../partials/print_header.php';
                ?>
                <?php if ($message): ?>
                    <div class="alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($action == 'list'): ?>
                    <div class="table-container">
                        <div class="table-header">
                            <h2>Tuition Records (<?php echo $tui_count; ?>)</h2>
                            <div style="display:flex;gap:10px;">
                                <a href="tuition.php?export=excel&year=<?php echo $selected_year; ?>" class="btn btn-primary js-export-totp">Export Excel</a>
                                <a href="tuition.php?action=add&year=<?php echo $selected_year; ?>" class="btn btn-primary">+ Add Record</a>
                            </div>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Scholar</th>
                                    <th>Scholarship Incharge</th>
                                    <th>School Year</th>
                                    <th>Semester</th>
                                    <th style="text-align:center;">Sailing Amount (per semester)</th>
                                    <th>Total</th>
                                    <th>Amount Paid</th>
                                    <th>Balance</th>
                                    <th>Status</th>
                                    <th>Date Paid</th>
                                    <th>Encoded By</th>
                                    <th class="actions-col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($tuitions && $tuitions->num_rows > 0): ?>
                                    <?php while ($row = $tuitions->fetch_assoc()): ?>
                                        <?php
                                        $s_type = trim($row['scholar_type'] ?? '');
                                        $sailing_amount = ($s_type !== '' && isset($scholar_type_limits[$s_type])) ? $scholar_type_limits[$s_type] : null;
                                        $t_total = (float)$row['total_fee'];
                                        $t_paid = (float)$row['amount_paid'];
                                        if ($t_total > 0 && $t_paid >= $t_total) {
                                            $t_status = 'Paid';
                                        } elseif ($t_paid > 0) {
                                            $t_status = 'Partial';
                                        } else {
                                            $t_status = 'Unpaid';
                                        }
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['scholar_name'] ?? '—'); ?></td>
                                            <td><?php echo htmlspecialchars($s_type !== '' ? $s_type : 'Not assigned'); ?></td>
                                            <td><?php echo format_school_year((int)$row['school_year']); ?></td>
                                            <td><?php echo htmlspecialchars($row['semester']); ?></td>
                                            <td style="text-align:center;"><?php echo $sailing_amount !== null ? '&#8369;' . number_format($sailing_amount, 2) : 'Not configured'; ?></td>
                                            <td>&#8369;<?php echo number_format($row['total_fee'], 2); ?></td>
                                            <td>&#8369;<?php echo number_format($row['amount_paid'], 2); ?></td>
                                            <td>&#8369;<?php echo number_format(max(0, $t_total - $t_paid), 2); ?></td>
                                            <td><span class="status-badge <?php echo $t_status == 'Paid' ? 'status-active' : ($t_status == 'Partial' ? 'status-dropped' : 'status-inactive'); ?>"><?php echo $t_status; ?></span></td>
                                            <td><?php echo $row['date_paid'] ? date('M d, Y', strtotime($row['date_paid'])) : '-'; ?></td>
                                            <td><?php echo !empty($row['updated_by_name']) ? htmlspecialchars($row['updated_by_name']) : htmlspecialchars($row['entered_by'] ?? '—'); ?></td>
                                            <td class="actions">
                                                <div class="actions-menu">
                                                    <button type="button" class="actions-toggle" aria-haspopup="true" aria-expanded="false" aria-label="Actions" onclick="toggleActionsMenu(this, event)"><i class="fa fa-ellipsis-vertical"></i></button>
                                                    <div class="actions-dropdown">
                                                        <a href="receipt.php?year=<?php echo $selected_year; ?>&id=<?php echo $row['id']; ?>" class="actions-item"><i class="fa fa-receipt"></i> Receipt</a>
                                                        <a href="tuition.php?action=edit&id=<?php echo $row['id']; ?>&year=<?php echo $selected_year; ?>" class="actions-item"><i class="fa fa-pen"></i> Edit</a>
                                                        <form method="POST" onsubmit="return confirm('Delete this tuition record?');">
                                                            <button type="submit" name="delete_tuition" value="<?php echo $row['id']; ?>" class="actions-item actions-item-danger"><i class="fa fa-trash"></i> Delete</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="12" class="empty-state"><div class="icon"><svg focusable="false" viewBox="0 0 24 24" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"></path></svg></div><p>No tuition records for <?php echo $selected_year; ?></p><p><small>Click "Add Record" to get started</small></p></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php elseif ($action == 'add' || $action == 'edit'): ?>
                    <div class="form-container">
                        <h2><?php echo $action == 'add' ? 'Add New Tuition' : 'Edit Tuition'; ?></h2>
                        <form id="tuition-form" method="POST" action="tuition.php?year=<?php echo $selected_year; ?>" enctype="multipart/form-data">
                            <?php if ($action == 'edit'): ?>
                                <input type="hidden" name="id" value="<?php echo $tui['id']; ?>">
                                <input type="hidden" name="edit_tuition" value="1">
                            <?php else: ?>
                                <input type="hidden" name="add_tuition" value="1">
                            <?php endif; ?>
                            <input type="hidden" name="school_year" value="<?php echo $selected_year; ?>">

                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Scholar *</label>
                                    <input type="text" id="scholar_search" placeholder="Search scholar by name..." autocomplete="off" aria-label="Search scholar" style="margin-bottom:8px;">
                                    <select name="scholar_id" id="scholar_select" required>
                                        <option value="">-- Select Scholar --</option>
                                        <?php
                                        $sel = $action == 'edit' ? $scholars2 : $scholars;
                                        foreach ($sel as $s):
                                            $selected = (($action == 'edit' && $tui['scholar_id'] == $s['id']) || ($action == 'add' && $preselect_scholar == $s['id'])) ? 'selected' : '';
                                            $type = $s['scholar_type'] ?? '';
                                            $allowed = isset($scholar_type_limits[$type]) ? $scholar_type_limits[$type] : '';
                                        ?>
                                            <option value="<?php echo $s['id']; ?>" data-scholar-type="<?php echo htmlspecialchars($type); ?>" data-allowed-amount="<?php echo $allowed !== '' ? $allowed : ''; ?>" data-semester="<?php echo htmlspecialchars($s['semester'] ?? ''); ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($s['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small id="scholar-search-empty" style="display:none; color:#b91c1c; margin-top:6px;">No scholars match your search.</small>
                                </div>
                                <div class="form-group">
                                    <label>Scholarship Incharge</label>
                                    <input type="text" id="scholar_type_display" readonly value="<?php echo ($action == 'edit' && $edit_scholar_type !== '') ? htmlspecialchars($edit_scholar_type) : ''; ?>" placeholder="Auto-filled based on scholar">
                                </div>
                                <div class="form-group">
                                    <label>Sailing Amount (Grant per Semester)</label>
                                    <input type="text" id="allowed_amount_display" readonly value="<?php echo $action == 'edit' && $edit_allowed_amount !== null ? '&#8369;' . number_format($edit_allowed_amount, 2) : ''; ?>">
                                    <small style="color:#666;">This amount can be received again in each semester.</small>
                                </div>
                                <div class="form-group">
                                    <label>Payment Status</label>
                                    <input type="text" id="display_payment_status" readonly value="<?php echo $action == 'edit' && isset($tui['payment_status']) ? htmlspecialchars($tui['payment_status']) : 'Unpaid'; ?>">
                                    <small style="color:#666;">Automatically determined by the amount paid</small>
                                </div>
                                <div class="form-group">
                                    <label>Semester *</label>
                                    <select name="semester" required style="pointer-events:none;background:#f3f4f6;color:#374151;" tabindex="-1" aria-readonly="true">
                                        <option value="">-- Select --</option>
                                        <option value="1st Semester" <?php echo ($action == 'edit' && $tui['semester'] == '1st Semester') ? 'selected' : ''; ?>>1st Semester</option>
                                        <option value="2nd Semester" <?php echo ($action == 'edit' && $tui['semester'] == '2nd Semester') ? 'selected' : ''; ?>>2nd Semester</option>
                                        <option value="Summer" <?php echo ($action == 'edit' && $tui['semester'] == 'Summer') ? 'selected' : ''; ?>>Summer</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Amount Paid</label>
                                    <input type="number" step="0.01" min="0" name="amount_paid" placeholder="e.g. 10000" value="<?php echo $action == 'edit' ? $tui['amount_paid'] : ''; ?>">
                                    <small id="grant-remaining-hint" style="display:block; color:#666; margin-top:6px;"></small>
                                    <div id="amount-limit-error" class="alert-error" style="display:none; margin-top:8px; padding:8px; font-size:13px;"></div>
                                </div>
                                <div class="form-group">
                                    <label>Balance</label>
                                    <input type="text" id="balance_display" readonly value="<?php echo $action == 'edit' ? '&#8369;' . number_format((float)$tui['balance'], 2) : '&#8369;0.00'; ?>">
                                    <small style="color:#666;">Grant minus this payment (each semester has its own grant)</small>
                                </div>
                                <div class="form-group">
                                    <label>Date Paid</label>
                                    <input type="date" name="date_paid" value="<?php echo $action == 'edit' ? $tui['date_paid'] : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Payment Method</label>
                                    <select name="payment_method" id="payment_method">
                                        <option value="Cash" <?php echo ($action == 'edit' && ($tui['payment_method'] ?? 'Cash') == 'Cash') ? 'selected' : ''; ?>>Cash</option>
                                        <option value="Check" <?php echo ($action == 'edit' && ($tui['payment_method'] ?? '') == 'Check') ? 'selected' : ''; ?>>Check</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>OR No.</label>
                                    <input type="text" name="or_number" placeholder="e.g. OR-2026-00123" value="<?php echo $action == 'edit' ? htmlspecialchars($tui['or_number'] ?? '') : ''; ?>">
                                </div>
                                <div class="form-group check-group" id="check_number_group" <?php echo ($action == 'edit' && ($tui['payment_method'] ?? 'Cash') != 'Check') ? 'style="display:none;"' : ''; ?>>
                                    <label>Check Number</label>
                                    <input type="text" name="check_number" placeholder="e.g. 00123456789" value="<?php echo $action == 'edit' ? htmlspecialchars($tui['check_number'] ?? '') : ''; ?>">
                                </div>
                                <div class="form-group check-group" id="check_image_group" <?php echo ($action == 'edit' && ($tui['payment_method'] ?? 'Cash') != 'Check') ? 'style="display:none;"' : ''; ?>>
                                    <label>Picture of Check</label>
                                    <input type="file" name="check_image" accept="image/jpeg,image/png,image/gif,image/webp">
                                    <?php if ($action == 'edit' && !empty($tui['check_image'])): ?>
                                        <div style="margin-top:8px;">
                                            <img src="../<?php echo htmlspecialchars($tui['check_image']); ?>" alt="Check" style="max-height:70px; border-radius:6px; border:1px solid #e2e8f0;">
                                            <label style="display:block; font-size:12px; margin-top:4px;">
                                                <input type="checkbox" name="remove_check_image" value="1"> Remove current image
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label>Picture of Cash Receipt</label>
                                    <input type="file" name="cash_receipt_image" accept="image/jpeg,image/png,image/gif,image/webp">
                                    <?php if ($action == 'edit' && !empty($tui['cash_receipt_image'])): ?>
                                        <div style="margin-top:8px;">
                                            <img src="../<?php echo htmlspecialchars($tui['cash_receipt_image']); ?>" alt="Cash receipt" style="max-height:70px; border-radius:6px; border:1px solid #e2e8f0;">
                                            <label style="display:block; font-size:12px; margin-top:4px;">
                                                <input type="checkbox" name="remove_cash_receipt_image" value="1"> Remove current image
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group full-width">
                                    <label>Remarks</label>
                                     <textarea name="remarks" placeholder="e.g. Tuition fully covered by scholarship grant."><?php echo $action == 'edit' ? htmlspecialchars($tui['remarks'] ?? '') : ''; ?></textarea>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button id="tuition-submit-button" type="submit" class="btn btn-success"><?php echo $action == 'add' ? 'Add Tuition' : 'Update Tuition'; ?></button>
                                <a href="tuition.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    function toggleCheckFields() {
        var method = document.getElementById('payment_method');
        if (!method) {
            return;
        }
        var isCheck = method.value === 'Check';
        var numberGroup = document.getElementById('check_number_group');
        if (numberGroup) {
            numberGroup.style.display = isCheck ? '' : 'none';
        }
        var imageGroup = document.getElementById('check_image_group');
        if (imageGroup) {
            imageGroup.style.display = isCheck ? '' : 'none';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var pm = document.getElementById('payment_method');
        if (pm) {
            pm.addEventListener('change', toggleCheckFields);
            toggleCheckFields();
        }
    });

    function getNumericValue(selector) {
        var el = document.querySelector(selector);
        return el && el.value !== '' ? parseFloat(el.value) || 0 : 0;
    }

    function calculateBalance() {
        var total = currentAllowedAmount !== null ? currentAllowedAmount : 0;
        var paid = getNumericValue('input[name="amount_paid"]');
        var status = 'Unpaid';

        if (paid >= total && total > 0) {
            status = 'Paid';
        } else if (paid > 0) {
            status = 'Partial';
        }

        var balanceDisplay = document.getElementById('balance_display');
        if (balanceDisplay) {
            balanceDisplay.value = formatCurrency(Math.max(0, total - paid));
        }

        var statusDisplay = document.getElementById('display_payment_status');
        if (statusDisplay) {
            statusDisplay.value = status;
        }
    }

    var scholarTypeLimits = <?php echo json_encode($scholar_type_limits); ?>;
    var usedBySemester = <?php echo json_encode((object)$used_by_semester); ?>;
    var currentAllowedAmount = <?php echo $edit_allowed_amount !== null ? $edit_allowed_amount : 'null'; ?>;
    var isEditMode = <?php echo $action == 'edit' ? 'true' : 'false'; ?>;
    var editScholarId = <?php echo ($action == 'edit' && isset($tui['scholar_id'])) ? (int)$tui['scholar_id'] : 0; ?>;
    var editSemester = <?php echo json_encode($action == 'edit' && isset($tui['semester']) ? (string)$tui['semester'] : ''); ?>;
    var editAmountPaid = <?php echo ($action == 'edit' && isset($tui['amount_paid'])) ? (float)$tui['amount_paid'] : 0; ?>;
    var amountTouched = false;
    var currentUsed = 0;
    var currentRemaining = null;

    function getSelectedSemester() {
        var semesterSelect = document.querySelector('select[name="semester"]');
        return semesterSelect ? semesterSelect.value : '';
    }

    function applyScholarSemester() {
        var scholarSelect = document.getElementById('scholar_select');
        var semesterSelect = document.querySelector('select[name="semester"]');
        if (!scholarSelect || !semesterSelect) {
            return;
        }
        var selected = scholarSelect.options[scholarSelect.selectedIndex];
        var semester = selected ? selected.getAttribute('data-semester') : '';
        if (selected && selected.value !== '' && semester) {
            semesterSelect.value = semester;
        }
    }

    function formatCurrency(value) {
        return '\u20B1' + parseFloat(value || 0).toFixed(2);
    }

    function updateScholarDetailDisplay() {
        var select = document.getElementById('scholar_select');
        if (!select) {
            return;
        }
        var selected = select.options[select.selectedIndex];
        var scholarType = selected ? selected.getAttribute('data-scholar-type') : '';
        var allowed = selected ? selected.getAttribute('data-allowed-amount') : '';

        if (allowed === '' && scholarType && scholarTypeLimits[scholarType] !== undefined) {
            allowed = scholarTypeLimits[scholarType];
        }

        var typeDisplay = document.getElementById('scholar_type_display');
        if (typeDisplay) {
            typeDisplay.value = scholarType || '';
        }
        var allowedDisplay = document.getElementById('allowed_amount_display');
        if (allowedDisplay) {
            allowedDisplay.value = allowed !== '' && allowed !== null ? formatCurrency(allowed) : 'Not configured';
        }
        currentAllowedAmount = allowed !== '' && allowed !== null ? parseFloat(allowed) : null;

        var semester = getSelectedSemester();
        var used = 0;
        var perSemester = selected && selected.value ? usedBySemester[selected.value] : null;
        if (perSemester && semester && perSemester[semester] !== undefined) {
            used = parseFloat(perSemester[semester]) || 0;
        }
        if (isEditMode && selected && selected.value && parseFloat(selected.value) === editScholarId && semester === editSemester) {
            used = Math.max(0, used - editAmountPaid);
        }
        currentUsed = used;
        currentRemaining = currentAllowedAmount !== null ? Math.max(0, currentAllowedAmount - currentUsed) : null;

        var hint = document.getElementById('grant-remaining-hint');
        if (hint) {
            var studentSelected = selected && selected.value !== '';
            if (!studentSelected) {
                hint.textContent = 'Select a scholar to see the remaining grant.';
            } else if (semester === '') {
                hint.textContent = 'Select a semester to see the remaining grant.';
            } else if (currentAllowedAmount === null) {
                hint.textContent = 'No grant is configured for this scholarship type.';
            } else {
                hint.textContent = 'Remaining grant for ' + semester + ': ' + formatCurrency(currentRemaining) + ' of ' + formatCurrency(currentAllowedAmount) + '.';
            }
        }

        var amountPaidInput = document.querySelector('input[name="amount_paid"]');
        if (!isEditMode && !amountTouched && amountPaidInput && currentAllowedAmount !== null && selected && selected.value !== '' && semester !== '') {
            applyGrantToTuition();
        }

        validateAmountPaid();
        calculateBalance();
    }

    function applyGrantToTuition() {
        var amountPaidInput = document.querySelector('input[name="amount_paid"]');
        if (!amountPaidInput || currentAllowedAmount === null) {
            return;
        }
        var select = document.getElementById('scholar_select');
        if (!select || select.value === '') {
            return;
        }
        amountPaidInput.value = (currentRemaining !== null ? currentRemaining : 0).toFixed(2);
        validateAmountPaid();
        calculateBalance();
    }

    function validateAmountPaid() {
        var amountPaidInput = document.querySelector('input[name="amount_paid"]');
        if (!amountPaidInput) {
            return true;
        }
        var amountPaid = Math.round((parseFloat(amountPaidInput.value) || 0) * 100) / 100;
        var errorContainer = document.getElementById('amount-limit-error');
        var tuition = currentAllowedAmount !== null ? Math.round(currentAllowedAmount * 100) / 100 : 0;
        var hasScholar = currentAllowedAmount !== null;
        var grantApplied = Math.min(amountPaid, tuition);
        var semester = getSelectedSemester();
        var semesterLabel = semester !== '' ? semester : 'this semester';

        if (hasScholar && amountPaid > tuition + 0.001) {
            if (errorContainer) {
                errorContainer.textContent = 'Invalid - Amount paid cannot exceed the ' + semesterLabel + ' grant of ' + formatCurrency(tuition) + '.';
                errorContainer.style.display = 'block';
            }
            return false;
        }

        if (hasScholar && currentRemaining !== null) {
            var remainingRounded = Math.round(currentRemaining * 100) / 100;
            if (grantApplied > remainingRounded + 0.001) {
                if (errorContainer) {
                    errorContainer.textContent = 'Invalid - Only ' + formatCurrency(remainingRounded) + ' of the ' + semesterLabel + ' grant is still available. The grant is reset for each semester.';
                    errorContainer.style.display = 'block';
                }
                return false;
            }
        }

        if (errorContainer) {
            errorContainer.style.display = 'none';
        }
        return true;
    }

    function initScholarSearch() {
        var search = document.getElementById('scholar_search');
        var select = document.getElementById('scholar_select');
        if (!search || !select) {
            return;
        }

        var placeholder = null;
        var templates = [];
        for (var i = 0; i < select.options.length; i++) {
            var opt = select.options[i];
            if (opt.value === '' && placeholder === null) {
                placeholder = opt.cloneNode(true);
            } else {
                templates.push(opt.cloneNode(true));
            }
        }

        function renderOptions() {
            var query = search.value.trim().toLowerCase();
            var currentValue = select.value;
            var currentOption = null;
            var matches = [];

            for (var i = 0; i < templates.length; i++) {
                var opt = templates[i];
                var text = (opt.textContent || opt.innerText || '').toLowerCase();
                if (currentValue !== '' && opt.value === currentValue) {
                    currentOption = opt;
                }
                if (query === '' || text.indexOf(query) !== -1) {
                    matches.push(opt);
                }
            }

            select.innerHTML = '';
            if (placeholder) {
                select.appendChild(placeholder.cloneNode(true));
            }

            if (currentOption && matches.indexOf(currentOption) === -1) {
                select.appendChild(currentOption.cloneNode(true));
            }
            for (var j = 0; j < matches.length; j++) {
                select.appendChild(matches[j].cloneNode(true));
            }

            if (currentValue !== '') {
                select.value = currentValue;
            }

            var empty = document.getElementById('scholar-search-empty');
            if (empty) {
                empty.style.display = (query !== '' && matches.length === 0) ? 'block' : 'none';
            }
        }

        search.addEventListener('input', renderOptions);
        search.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') {
                return;
            }
            event.preventDefault();
            var visible = [];
            for (var i = 1; i < select.options.length; i++) {
                if (select.options[i].value !== '') {
                    visible.push(select.options[i]);
                }
            }
            if (visible.length === 1) {
                select.value = visible[0].value;
                select.dispatchEvent(new Event('change'));
            }
        });
    }

    function initTuitionForm() {
        initScholarSearch();
        var scholarSelect = document.getElementById('scholar_select');
        if (scholarSelect) {
            scholarSelect.addEventListener('change', function () {
                amountTouched = false;
                applyScholarSemester();
                updateScholarDetailDisplay();
            });
        }
        var semesterSelect = document.querySelector('select[name="semester"]');
        if (semesterSelect) {
            semesterSelect.addEventListener('change', function () {
                updateScholarDetailDisplay();
            });
        }
        var amountPaidInput = document.querySelector('input[name="amount_paid"]');
        if (amountPaidInput) {
            amountPaidInput.addEventListener('input', function () {
                amountTouched = true;
                validateAmountPaid();
                calculateBalance();
            });
        }
        var form = document.getElementById('tuition-form');
        if (form) {
            var submitting = false;
            form.addEventListener('submit', function (event) {
                if (!validateAmountPaid()) {
                    event.preventDefault();
                    return false;
                }
                if (submitting) {
                    event.preventDefault();
                    return false;
                }
                submitting = true;
                var submitButton = document.getElementById('tuition-submit-button');
                if (submitButton) {
                    submitButton.textContent = '<?php echo $action == 'add' ? 'Saving...' : 'Updating...'; ?>';
                }
            });
        }
        if (!isEditMode) {
            applyScholarSemester();
        }
        updateScholarDetailDisplay();
    }

    initTuitionForm();
    </script>
<script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="../js/sidebar.js"></script>
<?php include __DIR__ . '/../partials/totp_export_modal.php'; ?>
</body>
</html>
