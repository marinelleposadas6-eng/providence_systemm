<?php
require '../config/session.php';
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'program_officer') {
    header("Location: ../auth/login_program_officer.php");
    exit();

}

require '../config/db.php';
require '../config/scholars_functions.php';
$brand_id = getCurrentBrandId();

$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$year_range = getAcademicYearRange();
$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$is_finance = function_exists('isFinanceOfficer') && isFinanceOfficer();
if ($is_finance) { $action = 'list'; }
$message = '';
$error = '';
$participation_options = getMonitoringParticipationOptions();

function sanitizeParticipation($value, $options) {
    $value = trim((string)$value);
    return isset($options[$value]) ? $value : '';
}

function formatMonitoringTimeRange($time_in, $time_out) {
    $in = !empty($time_in) ? date('h:i A', strtotime($time_in)) : '';
    $out = !empty($time_out) ? date('h:i A', strtotime($time_out)) : '';
    if ($in === '' && $out === '') return '';
    return ($in !== '' ? $in : '-') . ' - ' . ($out !== '' ? $out : '-');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
if ($is_finance) {
        header("Location: monitoring.php?year=$selected_year");
        exit();
    }
    if (isset($_POST['add_monitoring'])) {
        $scholar_id_val = (isset($_POST['scholar_id']) && $_POST['scholar_id'] !== '') ? (int)$_POST['scholar_id'] : null;
        $scholar_name = trim($_POST['scholar_name'] ?? '');
        $parish = trim($_POST['parish'] ?? '');
        $social_form = $_POST['social_form'] ?? '';
        $social_apostolate = $_POST['social_apostolate'] ?? '';
        $formation = sanitizeParticipation($_POST['formation'] ?? '', $participation_options);
        $meeting = sanitizeParticipation($_POST['meeting'] ?? '', $participation_options);
        $time_in_val = !empty($_POST['time_in']) ? $_POST['time_in'] : null;
        $time_out_val = !empty($_POST['time_out']) ? $_POST['time_out'] : null;
        $social_apostolate_time_in_val = !empty($_POST['social_apostolate_time_in']) ? $_POST['social_apostolate_time_in'] : null;
        $social_apostolate_time_out_val = !empty($_POST['social_apostolate_time_out']) ? $_POST['social_apostolate_time_out'] : null;
        $formation_time_in_val = !empty($_POST['formation_time_in']) ? $_POST['formation_time_in'] : null;
        $formation_time_out_val = !empty($_POST['formation_time_out']) ? $_POST['formation_time_out'] : null;
        $meeting_time_in_val = !empty($_POST['meeting_time_in']) ? $_POST['meeting_time_in'] : null;
        $meeting_time_out_val = !empty($_POST['meeting_time_out']) ? $_POST['meeting_time_out'] : null;
        $follow_up_val = !empty($_POST['follow_up_date']) ? $_POST['follow_up_date'] : null;
        $remarks = trim($_POST['remarks'] ?? '');
        $status = isset($_POST['status']) && trim($_POST['status']) !== '' ? trim($_POST['status']) : 'Completed';

        $stmt = $conn->prepare("INSERT INTO monitoring (brand_id, scholar_id, scholar_name, parish, social_form, social_apostolate, formation, meeting, time_in, time_out, social_apostolate_time_in, social_apostolate_time_out, formation_time_in, formation_time_out, meeting_time_in, meeting_time_out, follow_up_date, remarks, status, year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ii" . str_repeat("s", 17) . "i", $brand_id, $scholar_id_val, $scholar_name, $parish, $social_form, $social_apostolate, $formation, $meeting, $time_in_val, $time_out_val, $social_apostolate_time_in_val, $social_apostolate_time_out_val, $formation_time_in_val, $formation_time_out_val, $meeting_time_in_val, $meeting_time_out_val, $follow_up_val, $remarks, $status, $selected_year);
        if ($stmt->execute()) {
            logActivity($conn, 'Monitoring', 'Added', "Added monitoring for \"$scholar_name\" ({$social_form})", $selected_year);
            header("Location: monitoring.php?year=$selected_year&msg=added");
            exit();

        } else {
            $error = "Failed to add monitoring record. Please check your input and try again.";
        }
    }

    if (isset($_POST['edit_monitoring'])) {
        $id = (int)$_POST['id'];
        $scholar_id_val = (isset($_POST['scholar_id']) && $_POST['scholar_id'] !== '') ? (int)$_POST['scholar_id'] : null;
        $scholar_name = trim($_POST['scholar_name'] ?? '');
        $parish = trim($_POST['parish'] ?? '');
        $social_form = $_POST['social_form'] ?? '';
        $social_apostolate = $_POST['social_apostolate'] ?? '';
        $formation = sanitizeParticipation($_POST['formation'] ?? '', $participation_options);
        $meeting = sanitizeParticipation($_POST['meeting'] ?? '', $participation_options);
        $time_in_val = !empty($_POST['time_in']) ? $_POST['time_in'] : null;
        $time_out_val = !empty($_POST['time_out']) ? $_POST['time_out'] : null;
        $social_apostolate_time_in_val = !empty($_POST['social_apostolate_time_in']) ? $_POST['social_apostolate_time_in'] : null;
        $social_apostolate_time_out_val = !empty($_POST['social_apostolate_time_out']) ? $_POST['social_apostolate_time_out'] : null;
        $formation_time_in_val = !empty($_POST['formation_time_in']) ? $_POST['formation_time_in'] : null;
        $formation_time_out_val = !empty($_POST['formation_time_out']) ? $_POST['formation_time_out'] : null;
        $meeting_time_in_val = !empty($_POST['meeting_time_in']) ? $_POST['meeting_time_in'] : null;
        $meeting_time_out_val = !empty($_POST['meeting_time_out']) ? $_POST['meeting_time_out'] : null;
        $follow_up_val = !empty($_POST['follow_up_date']) ? $_POST['follow_up_date'] : null;
        $remarks = trim($_POST['remarks'] ?? '');
        $status = trim($_POST['status'] ?? 'Completed'); if ($status === '') $status = 'Completed';

        $stmt = $conn->prepare("UPDATE monitoring SET scholar_id=?, scholar_name=?, parish=?, social_form=?, social_apostolate=?, formation=?, meeting=?, time_in=?, time_out=?, social_apostolate_time_in=?, social_apostolate_time_out=?, formation_time_in=?, formation_time_out=?, meeting_time_in=?, meeting_time_out=?, follow_up_date=?, remarks=?, status=? WHERE id=?");
        $stmt->bind_param("i" . str_repeat("s", 17) . "i", $scholar_id_val, $scholar_name, $parish, $social_form, $social_apostolate, $formation, $meeting, $time_in_val, $time_out_val, $social_apostolate_time_in_val, $social_apostolate_time_out_val, $formation_time_in_val, $formation_time_out_val, $meeting_time_in_val, $meeting_time_out_val, $follow_up_val, $remarks, $status, $id);
        if ($stmt->execute()) {
            logActivity($conn, 'Monitoring', 'Updated', "Updated monitoring record #$id for \"$scholar_name\"", $selected_year);
            header("Location: monitoring.php?year=$selected_year&msg=updated");
            exit();

        } else {
            $error = "Failed to update monitoring record. Please check your input and try again.";
        }
    }

    if (isset($_POST['delete_monitoring'])) {
        $id = (int)$_POST['delete_monitoring'];
        $chk = $conn->query("SELECT scholar_name, social_form FROM monitoring WHERE id = $id");
        $del_info = $chk ? $chk->fetch_assoc() : null;
        $stmt = $conn->prepare("DELETE FROM monitoring WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        logActivity($conn, 'Monitoring', 'Deleted', "Deleted monitoring record #$id" . ($del_info ? " for \"{$del_info['scholar_name']}\"" : ''), $selected_year);
        header("Location: monitoring.php?year=$selected_year&msg=deleted");
        exit();

    }
}

$month_label = $selected_month > 0 ? " - " . date('F', mktime(0, 0, 0, $selected_month, 1)) : "";
if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'added') $message = 'Monitoring entry added successfully!';
    if ($_GET['msg'] == 'updated') $message = 'Monitoring entry updated successfully!';
    if ($_GET['msg'] == 'deleted') $message = 'Monitoring entry deleted successfully!';
}

$monitoring_query = "SELECT m.*, s.school as scholar_school FROM monitoring m LEFT JOIN scholars s ON m.scholar_id = s.id WHERE m.year = ? AND m.brand_id = ?";
$params = [$selected_year, $brand_id];
$types = "ii";
if ($selected_month > 0) {
    $monitoring_query .= " AND MONTH(m.created_at) = ?";
    $params[] = $selected_month;
    $types .= "i";
}
$monitoring_query .= " ORDER BY m.created_at DESC";
$stmt = $conn->prepare($monitoring_query);
if ($stmt) {
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $monitoring = $stmt->get_result();
} else {
    $monitoring = null;
}
$mon_count = $monitoring ? $monitoring->num_rows : 0;

$stmt2 = $conn->prepare("SELECT id, name, parish, scholar_type FROM scholars WHERE year = ? AND brand_id = ? ORDER BY name ASC");
    if ($stmt2) {
        $stmt2->bind_param("ii", $selected_year, $brand_id);
        $stmt2->execute();
        $scholars_result = $stmt2->get_result();
    } else {
        $scholars_result = null;
    }

    $scholar_types_result = $conn->query("SELECT id, name, grant_type, grant_amount FROM scholar_types WHERE year = $selected_year AND brand_id = $brand_id ORDER BY name ASC");

if ($action == 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt3 = $conn->prepare("SELECT * FROM monitoring WHERE id = ?");
    if ($stmt3) {
        $stmt3->bind_param("i", $id);
        $stmt3->execute();
        $result = $stmt3->get_result();
        $mon = $result ? $result->fetch_assoc() : null;
    } else {
        $mon = null;
    }
    if ($mon) {
$stmt4 = $conn->prepare("SELECT id, name, parish, scholar_type FROM scholars WHERE year = ? AND brand_id = ? ORDER BY name ASC");
        if ($stmt4) {
            $stmt4->bind_param("ii", $selected_year, $brand_id);
            $stmt4->execute();
            $scholars_result2 = $stmt4->get_result();
        }
    }
}

// Export to Excel
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    require_once __DIR__ . '/../config/export_functions.php';

    $export_query = "SELECT m.*, s.school as scholar_school FROM monitoring m LEFT JOIN scholars s ON m.scholar_id = s.id WHERE m.year = ? AND m.brand_id = ?";
    $export_params = [$selected_year, $brand_id];
    $export_types = "ii";
    if ($selected_month > 0) {
        $export_query .= " AND MONTH(m.created_at) = ?";
        $export_params[] = $selected_month;
        $export_types .= "i";
    }
    $export_query .= " ORDER BY m.created_at DESC";
    $export_stmt = $conn->prepare($export_query);
    $export_rows = null;
    if ($export_stmt) {
        $export_stmt->bind_param($export_types, ...$export_params);
        $export_stmt->execute();
        $export_rows = $export_stmt->get_result();
    }

    $month_name = $selected_month > 0 ? date('F', mktime(0, 0, 0, $selected_month, 1)) : '';
    $month_suffix = $month_name !== '' ? '_' . $month_name : '';
    $filters = ['Year: ' . $selected_year];
    if ($month_name !== '') $filters[] = 'Month: ' . $month_name;

    $columns = [
        ['label' => 'Scholar Name', 'width' => 190, 'align' => 'left'],
        ['label' => 'Parish', 'width' => 175, 'align' => 'left'],
        ['label' => 'Parish Involvement', 'width' => 160, 'align' => 'left'],
        ['label' => 'Parish Involvement Time', 'width' => 130, 'align' => 'center'],
        ['label' => 'Social Apostolate', 'width' => 160, 'align' => 'left'],
        ['label' => 'Social Apostolate Time', 'width' => 130, 'align' => 'center'],
        ['label' => 'Formation', 'width' => 110, 'align' => 'center'],
        ['label' => 'Formation Time', 'width' => 130, 'align' => 'center'],
        ['label' => 'Meeting', 'width' => 110, 'align' => 'center'],
        ['label' => 'Meeting Time', 'width' => 130, 'align' => 'center'],
        ['label' => 'Status', 'width' => 100, 'align' => 'center'],
        ['label' => 'Follow Up Date', 'width' => 110, 'align' => 'center'],
        ['label' => 'Remarks', 'width' => 240, 'align' => 'left'],
    ];

    excelExportStart(
        "Monitoring_Report_{$selected_year}{$month_suffix}.xls",
        'Monitoring Report',
        $columns,
        [
            'sheet' => 'Monitoring',
            'subtitle' => 'Year ' . $selected_year . ($month_name !== '' ? '  |  ' . $month_name : ''),
            'filters' => $filters,
            'landscape' => true,
        ]
    );

    $count = 0;
    if ($export_rows) {
        while ($row = $export_rows->fetch_assoc()) {
            $count++;
            $status = ($row['status'] == '0' || $row['status'] === 0 || $row['status'] === '') ? 'Completed' : $row['status'];
            echo '<tr' . (($count % 2 === 0) ? ' class="row-alt"' : '') . '>';
            echo excelCell($row['scholar_name'] ?? '', 'text', 'left', 'cell-name');
            echo excelCell($row['parish'] ?? '', 'text', 'left');
            echo excelCell($row['social_form'] ?? '', 'text', 'left');
            echo excelCell(formatMonitoringTimeRange($row['time_in'] ?? '', $row['time_out'] ?? ''), 'text', 'center');
            echo excelCell($row['social_apostolate'] ?? '', 'text', 'left');
            echo excelCell(formatMonitoringTimeRange($row['social_apostolate_time_in'] ?? '', $row['social_apostolate_time_out'] ?? ''), 'text', 'center');
            echo excelCell($row['formation'] ?? '', 'text', 'center');
            echo excelCell(formatMonitoringTimeRange($row['formation_time_in'] ?? '', $row['formation_time_out'] ?? ''), 'text', 'center');
            echo excelCell($row['meeting'] ?? '', 'text', 'center');
            echo excelCell(formatMonitoringTimeRange($row['meeting_time_in'] ?? '', $row['meeting_time_out'] ?? ''), 'text', 'center');
            echo excelCell($status, 'text', 'center', excelStatusClass($status));
            echo excelCell($row['follow_up_date'] ?? '', 'date');
            echo excelCell($row['remarks'] ?? '', 'text', 'left', 'cell-wrap');
            echo '</tr>';
        }
    }
    if ($count === 0) echo excelEmptyRow('No monitoring records found for the selected filters.');
    excelExportEnd('Total monitoring records: ' . $count . '  |  Year ' . $selected_year . ($month_name !== '' ? '  |  ' . $month_name : ''));
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    </head>
<body>
    <?php $page_title = 'Monitoring'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>

        <main class="main-content">

            <div class="content-area">
                <?php
                    $print_report_title = 'Scholar Monitoring Report - School Year ' . format_school_year($selected_year);
                    $print_report_meta = trim($month_label) !== '' ? 'Month: ' . trim($month_label) : 'All Months';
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
                            <h2>Monitoring Records (<?php echo $mon_count; ?>)</h2>
                            <div style="display:flex;gap:10px;">
                                <a href="monitoring.php?export=excel&year=<?php echo $selected_year; ?>&amp;month=<?php echo (int)$selected_month; ?>" class="btn btn-success">&#9654; Export Excel</a>
                                <?php if (!$is_finance): ?>
                                <a href="monitoring.php?action=add&year=<?php echo $selected_year; ?>" class="btn btn-primary">+ Add Monitoring</a>
                                <?php endif; ?>
                            </div>

                        </div>
                        <table>
                            <thead>
                                    <tr>
                                        <th>Scholar</th>
                                        <th>Parish</th>
                                        <th>Parish Involvement</th>
                                        <th>Social Apostolate</th>
                                        <th>Formation</th>
                                        <th>Meeting</th>
                                        <th>Status</th>
                                        <th>Follow Up</th>
                                        <?php if (!$is_finance): ?><th class="actions-col">Actions</th><?php endif; ?>
                                    </tr>
                            </thead>
                            <tbody>
                                <?php if ($monitoring && $monitoring->num_rows > 0): ?>
                                    <?php while ($row = $monitoring->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['scholar_name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['parish'] ?? '-'); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($row['social_form'] ?? '-'); ?>
                                                <?php $pi_time = formatMonitoringTimeRange($row['time_in'] ?? '', $row['time_out'] ?? ''); if ($pi_time !== ''): ?>
                                                    <br><small><?php echo htmlspecialchars($pi_time); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($row['social_apostolate'] ?? '-'); ?>
                                                <?php $sa_time = formatMonitoringTimeRange($row['social_apostolate_time_in'] ?? '', $row['social_apostolate_time_out'] ?? ''); if ($sa_time !== ''): ?>
                                                    <br><small><?php echo htmlspecialchars($sa_time); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php
                                                $formation_val = $row['formation'] ?? '';
                                                if ($formation_val !== '') {
                                                    echo '<span class="status-badge ' . ($participation_options[$formation_val] ?? 'status-planned') . '">' . htmlspecialchars($formation_val) . '</span>';
                                                } else {
                                                    echo '-';
                                                }
                                                $formation_time = formatMonitoringTimeRange($row['formation_time_in'] ?? '', $row['formation_time_out'] ?? '');
                                                if ($formation_time !== '') {
                                                    echo '<br><small>' . htmlspecialchars($formation_time) . '</small>';
                                                }
                                            ?></td>
                                            <td><?php
                                                $meeting_val = $row['meeting'] ?? '';
                                                if ($meeting_val !== '') {
                                                    echo '<span class="status-badge ' . ($participation_options[$meeting_val] ?? 'status-planned') . '">' . htmlspecialchars($meeting_val) . '</span>';
                                                } else {
                                                    echo '-';
                                                }
                                                $meeting_time = formatMonitoringTimeRange($row['meeting_time_in'] ?? '', $row['meeting_time_out'] ?? '');
                                                if ($meeting_time !== '') {
                                                    echo '<br><small>' . htmlspecialchars($meeting_time) . '</small>';
                                                }
                                            ?></td>
                                            <td><span class="status-badge <?php echo ($row['status'] == 'Completed') ? 'status-active' : (($row['status'] == 'Pending') ? 'status-planned' : (($row['status'] == 'In Progress') ? 'status-dropped' : 'status-planned')); ?>"><?php echo htmlspecialchars($row['status'] == '0' || $row['status'] === 0 ? 'Completed' : ($row['status'] ?? 'Completed')); ?></span></td>
                                            <td><?php echo $row['follow_up_date'] ? date('M d, Y', strtotime($row['follow_up_date'])) : '-'; ?></td>
                                            <?php if (!$is_finance): ?>
                                            <td class="actions">
                                                <div class="actions-menu">
                                                    <button type="button" class="actions-toggle" aria-haspopup="true" aria-expanded="false" aria-label="Actions" onclick="toggleActionsMenu(this, event)"><i class="fa fa-ellipsis-vertical"></i></button>
                                                    <div class="actions-dropdown">
                                                        <a href="monitoring.php?action=edit&id=<?php echo $row['id']; ?>&year=<?php echo $selected_year; ?>" class="actions-item"><i class="fa fa-pen"></i> Edit</a>
                                                        <form method="POST" onsubmit="return confirm('Delete this monitoring entry?');">
                                                            <button type="submit" name="delete_monitoring" value="<?php echo $row['id']; ?>" class="actions-item actions-item-danger"><i class="fa fa-trash"></i> Delete</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="9" class="empty-state"><div class="icon"><svg focusable="false" viewBox="0 0 24 24" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"></path></svg></div><p>No monitoring records for <?php echo $selected_year; ?></p><p><small>Click "Add Monitoring" to get started</small></p></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php elseif ($action == 'add' || $action == 'edit'): ?>
                    <div class="form-container">
                        <h2><?php echo $action == 'add' ? 'Add New Monitoring' : 'Edit Monitoring'; ?></h2>
                        <form method="POST" action="monitoring.php?year=<?php echo $selected_year; ?>">
                            <?php if ($action == 'edit'): ?>
                                <input type="hidden" name="id" value="<?php echo $mon['id']; ?>">
                            <?php endif; ?>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Scholar *</label>
                                    <select name="scholar_id" id="scholar_select" onchange="autoFillScholar()" required>
                                        <option value="">-- Select Scholar --</option>
                                        <?php
                                        $sel = $action == 'edit' ? ($scholars_result2 ?? null) : $scholars_result;
                                        if ($sel):
                                            while ($s = $sel->fetch_assoc()): ?>
                                            <option value="<?php echo $s['id']; ?>" data-name="<?php echo htmlspecialchars($s['name']); ?>" data-parish="<?php echo htmlspecialchars($s['parish'] ?? ''); ?>" data-scholar-type="<?php echo htmlspecialchars($s['scholar_type'] ?? ''); ?>" <?php echo ($action == 'edit' && isset($mon['scholar_id']) && $mon['scholar_id'] == $s['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['name']); ?></option>
                                        <?php endwhile; endif; ?>
                                    </select>
                                    <input type="hidden" name="scholar_name" id="scholar_name_input" value="<?php echo $action == 'edit' ? htmlspecialchars($mon['scholar_name']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Parish</label>
                                    <select name="parish" id="parish_input" style="display:none;">
                                        <option value="">-- Select Parish --</option>
                                        <?php foreach (getParishOptions($conn) as $parish_name): ?>
                                            <option value="<?php echo htmlspecialchars($parish_name); ?>" <?php echo ($action == 'edit' && ($mon['parish'] ?? '') == $parish_name) ? 'selected' : ''; ?>><?php echo htmlspecialchars($parish_name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div id="parish_display" class="form-readonly"><?php echo $action == 'edit' && !empty($mon['parish']) ? htmlspecialchars($mon['parish']) : 'Select a scholar to view their parish.'; ?></div>
                                </div>
                                <div class="form-group">
                                    <label>Scholarship Grant</label>
                                    <select id="scholar_grant_input" style="display:none;">
                                        <option value="">-- Select Scholarship Grant --</option>
                                        <?php if (isset($scholar_types_result)): $scholar_types_result->data_seek(0); while ($t = $scholar_types_result->fetch_assoc()): ?>
                                            <option value="<?php echo htmlspecialchars($t['name']); ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                                        <?php endwhile; endif; ?>
                                    </select>
                                    <div id="scholar_grant_display" class="form-readonly"><?php echo $action == 'edit' ? '—' : 'Select a scholar to view their scholarship grant.'; ?></div>
                                </div>
                                <div class="form-group">
                                    <label>Parish Involvement</label>
                                    <?php
                                    $pi_options = ['Lector', 'Commentator', 'Choir', 'Psalmist', 'Extraordinary Ministers of Holy Communion', 'Knights of the Altar', 'Youth Ministry', 'Usherettes'];
                                    $pi_current = $action == 'edit' ? ($mon['social_form'] ?? '') : '';
                                    $pi_is_other = $pi_current !== '' && !in_array($pi_current, $pi_options, true);
                                    ?>
                                    <select id="parish_involvement_select" onchange="toggleParishInvolvementOther()">
                                        <option value="">-- Select --</option>
                                        <?php foreach ($pi_options as $po): ?>
                                            <option value="<?php echo htmlspecialchars($po); ?>" <?php echo $pi_current === $po ? 'selected' : ''; ?>><?php echo htmlspecialchars($po); ?></option>
                                        <?php endforeach; ?>
                                        <option value="Other" <?php echo $pi_is_other ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                    <input type="text" id="parish_involvement_other" placeholder="Please specify" style="margin-top:8px;<?php echo $pi_is_other ? '' : 'display:none;'; ?>" value="<?php echo $pi_is_other ? htmlspecialchars($pi_current) : ''; ?>">
                                    <input type="hidden" name="social_form" id="parish_involvement_hidden" value="<?php echo htmlspecialchars($pi_current); ?>">
                                    <div style="display:flex;gap:8px;margin-top:8px;">
                                        <div style="flex:1;min-width:0;">
                                            <label style="font-size:12px;">Time In *</label>
                                            <input type="time" name="time_in" id="time_in_input" required value="<?php echo $action == 'edit' ? ($mon['time_in'] ?? '') : ''; ?>">
                                        </div>
                                        <div style="flex:1;min-width:0;">
                                            <label style="font-size:12px;">Time Out *</label>
                                            <input type="time" name="time_out" id="time_out_input" required value="<?php echo $action == 'edit' ? ($mon['time_out'] ?? '') : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Social Apostolate</label>
                                    <select name="social_apostolate">
                                        <option value="">-- Select --</option>
                                        <option value="Community Service" <?php echo ($action == 'edit' && ($mon['social_apostolate'] ?? '') == 'Community Service') ? 'selected' : ''; ?>>Community Service</option>
                                        <option value="Health & Welfare" <?php echo ($action == 'edit' && ($mon['social_apostolate'] ?? '') == 'Health & Welfare') ? 'selected' : ''; ?>>Health & Welfare</option>
                                        <option value="Student-Centered Outreach" <?php echo ($action == 'edit' && ($mon['social_apostolate'] ?? '') == 'Student-Centered Outreach') ? 'selected' : ''; ?>>Student-Centered Outreach</option>
                                        <option value="Service & Charity" <?php echo ($action == 'edit' && ($mon['social_apostolate'] ?? '') == 'Service & Charity') ? 'selected' : ''; ?>>Service & Charity</option>
                                    </select>
                                    <div style="display:flex;gap:8px;margin-top:8px;">
                                        <div style="flex:1;min-width:0;">
                                            <label style="font-size:12px;">Time In *</label>
                                            <input type="time" name="social_apostolate_time_in" id="social_apostolate_time_in_input" required value="<?php echo $action == 'edit' ? ($mon['social_apostolate_time_in'] ?? '') : ''; ?>">
                                        </div>
                                        <div style="flex:1;min-width:0;">
                                            <label style="font-size:12px;">Time Out *</label>
                                            <input type="time" name="social_apostolate_time_out" id="social_apostolate_time_out_input" required value="<?php echo $action == 'edit' ? ($mon['social_apostolate_time_out'] ?? '') : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Formation</label>
                                    <select name="formation" id="formation_input" onchange="computeMonitoringStatus()">
                                        <option value="">-- Select --</option>
                                        <?php foreach ($participation_options as $opt_label => $opt_class): ?>
                                            <option value="<?php echo htmlspecialchars($opt_label); ?>" <?php echo ($action == 'edit' && ($mon['formation'] ?? '') == $opt_label) ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt_label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div style="display:flex;gap:8px;margin-top:8px;">
                                        <div style="flex:1;min-width:0;">
                                            <label style="font-size:12px;">Time In *</label>
                                            <input type="time" name="formation_time_in" id="formation_time_in_input" required value="<?php echo $action == 'edit' ? ($mon['formation_time_in'] ?? '') : ''; ?>">
                                        </div>
                                        <div style="flex:1;min-width:0;">
                                            <label style="font-size:12px;">Time Out *</label>
                                            <input type="time" name="formation_time_out" id="formation_time_out_input" required value="<?php echo $action == 'edit' ? ($mon['formation_time_out'] ?? '') : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Meeting</label>
                                    <select name="meeting" id="meeting_input" onchange="computeMonitoringStatus()">
                                        <option value="">-- Select --</option>
                                        <?php foreach ($participation_options as $opt_label => $opt_class): ?>
                                            <option value="<?php echo htmlspecialchars($opt_label); ?>" <?php echo ($action == 'edit' && ($mon['meeting'] ?? '') == $opt_label) ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt_label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div style="display:flex;gap:8px;margin-top:8px;">
                                        <div style="flex:1;min-width:0;">
                                            <label style="font-size:12px;">Time In *</label>
                                            <input type="time" name="meeting_time_in" id="meeting_time_in_input" required value="<?php echo $action == 'edit' ? ($mon['meeting_time_in'] ?? '') : ''; ?>">
                                        </div>
                                        <div style="flex:1;min-width:0;">
                                            <label style="font-size:12px;">Time Out *</label>
                                            <input type="time" name="meeting_time_out" id="meeting_time_out_input" required value="<?php echo $action == 'edit' ? ($mon['meeting_time_out'] ?? '') : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Follow Up Date</label>
                                    <input type="date" name="follow_up_date" value="<?php echo $action == 'edit' ? $mon['follow_up_date'] : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Status</label>
                                    <input type="hidden" name="status" id="status_input" value="<?php echo $action == 'edit' ? htmlspecialchars($mon['status'] ?? 'Completed') : 'Completed'; ?>">
                                    <div id="status_display" class="form-readonly set"><?php echo $action == 'edit' ? htmlspecialchars($mon['status'] ?? 'Completed') : 'Completed'; ?></div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="<?php echo $action == 'add' ? 'add_monitoring' : 'edit_monitoring'; ?>" class="btn btn-success"><?php echo $action == 'add' ? 'Add Monitoring' : 'Update Monitoring'; ?></button>
                                <a href="monitoring.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script>
        function autoFillMonitoringTimes() {
            var now = new Date();
            var hh = String(now.getHours()).padStart(2, '0');
            var mm = String(now.getMinutes()).padStart(2, '0');
            var current = hh + ':' + mm;
            var timeIds = ['time_in_input', 'time_out_input', 'social_apostolate_time_in_input', 'social_apostolate_time_out_input', 'formation_time_in_input', 'formation_time_out_input', 'meeting_time_in_input', 'meeting_time_out_input'];
            for (var i = 0; i < timeIds.length; i++) {
                var field = document.getElementById(timeIds[i]);
                if (field && field.value === '') field.value = current;
            }
        }
        function computeMonitoringStatus() {
            var f = document.getElementById('formation_input');
            var m = document.getElementById('meeting_input');
            var hid = document.getElementById('status_input');
            var disp = document.getElementById('status_display');
            if (!disp || !hid) return;
            var fv = f ? f.value : '';
            var mv = m ? m.value : '';
            var status;
            if (fv === '' || mv === '') {
                status = 'Pending';
            } else if (fv === 'Absent' || mv === 'Absent') {
                status = 'In Progress';
            } else {
                status = 'Completed';
            }
            hid.value = status;
            disp.textContent = status;
            disp.classList.add('set');
        }
        function autoFillScholar() {
            var sel = document.getElementById('scholar_select');
            if (!sel) return;
            var opt = sel.options[sel.selectedIndex];
            var nameInput = document.getElementById('scholar_name_input');
            if (opt && opt.value !== '') {
                if (nameInput) nameInput.value = opt.getAttribute('data-name') || '';
                var parishDisplay = document.getElementById('parish_display');
                if (parishDisplay) {
                    var p = opt.getAttribute('data-parish') || '';
                    if (p && p.trim() !== '') {
                        var parishSelect = document.getElementById('parish_input');
                        if (parishSelect) {
                            for (var i = 0; i < parishSelect.options.length; i++) {
                                if (parishSelect.options[i].value === p) { parishSelect.selectedIndex = i; break; }
                            }
                        }
                        parishDisplay.textContent = p;
                        parishDisplay.classList.add('set');
                    } else {
                        var parishSelect2 = document.getElementById('parish_input');
                        if (parishSelect2) parishSelect2.selectedIndex = 0;
                        parishDisplay.textContent = 'No parish recorded for this scholar.';
                        parishDisplay.classList.remove('set');
                    }
                }
                var grantDisplay = document.getElementById('scholar_grant_display');
                if (grantDisplay) {
                    var st = opt.getAttribute('data-scholar-type') || '';
                    if (st && st.trim() !== '') {
                        grantDisplay.textContent = st;
                        grantDisplay.classList.add('set');
                    } else {
                        grantDisplay.textContent = 'No scholarship grant recorded for this scholar.';
                        grantDisplay.classList.remove('set');
                    }
                }
            } else {
                if (nameInput) nameInput.value = '';
                var parishDisplay2 = document.getElementById('parish_display');
                if (parishDisplay2) {
                    var parishSelect3 = document.getElementById('parish_input');
                    if (parishSelect3) parishSelect3.selectedIndex = 0;
                    parishDisplay2.textContent = 'Select a scholar to view their parish.';
                    parishDisplay2.classList.remove('set');
                }
                var grantDisplay2 = document.getElementById('scholar_grant_display');
                if (grantDisplay2) {
                    grantDisplay2.textContent = 'Select a scholar to view their scholarship grant.';
                    grantDisplay2.classList.remove('set');
                }
            }
        }
                        <?php if ($action == 'edit' && $mon): ?>
                        (function() {
                            var parishDisplay = document.getElementById('parish_display');
                            var parishVal = <?php echo json_encode($mon['parish'] ?? ''); ?>;
                            if (parishDisplay && parishVal) {
                                parishDisplay.textContent = parishVal;
                                parishDisplay.classList.add('set');
                            }
                            var grantDisplay = document.getElementById('scholar_grant_display');
                            <?php
                            $gval = '';
                            if (!empty($mon['scholar_id'])) {
                                $gq = $conn->prepare('SELECT scholar_type FROM scholars WHERE id = ?');
                                if ($gq) { $gq->bind_param('i', $mon['scholar_id']); $gq->execute(); $gr = $gq->get_result(); if ($gr && $gr->num_rows>0){ $ga=$gr->fetch_assoc(); $gval=$ga['scholar_type']??''; } }
                            }
                            ?>
                            var grantVal = <?php echo json_encode($gval); ?>;
                            if (grantDisplay) {
                                if (grantVal && grantVal !== '') {
                                    grantDisplay.textContent = grantVal;
                                    grantDisplay.classList.add('set');
                                } else {
                                    grantDisplay.textContent = 'No scholarship grant recorded for this scholar.';
                                    grantDisplay.classList.remove('set');
                                }
                            }
                        })();
                        <?php endif; ?>
                        function toggleParishInvolvementOther() {
                            var sel = document.getElementById('parish_involvement_select');
                            var other = document.getElementById('parish_involvement_other');
                            var hid = document.getElementById('parish_involvement_hidden');
                            if (!sel || !other || !hid) return;
                            if (sel.value === 'Other') {
                                other.style.display = 'block';
                                hid.value = other.value;
                            } else {
                                other.style.display = 'none';
                                hid.value = sel.value;
                            }
                        }
                        function syncParishInv() {
                            var sel = document.getElementById('parish_involvement_select');
                            var other = document.getElementById('parish_involvement_other');
                            var hid = document.getElementById('parish_involvement_hidden');
                            if (!sel || !other || !hid) return;
                            hid.value = sel.value === 'Other' ? other.value : sel.value;
                        }
                        document.addEventListener('change', function(e){
                            if (e.target && e.target.id === 'parish_involvement_other') { syncParishInv(); }
                        });
                        document.addEventListener('submit', function(){ syncParishInv(); });
                        toggleParishInvolvementOther();
                        computeMonitoringStatus();
                        autoFillMonitoringTimes();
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

