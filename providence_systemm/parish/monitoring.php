<?php
require '../config/session.php';
if (!isset($_SESSION['parish_user'])) {
    header("Location: ../auth/login_parish.php");
    exit();
}

require '../config/db.php';
require '../config/scholars_functions.php';

$parish = $_SESSION['parish_name'];
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$year_range = getAcademicYearRange();
$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';
$error = '';
$mon = null;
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

    if (isset($_POST['add_monitoring'])) {
        $scholar_id_val = (isset($_POST['scholar_id']) && $_POST['scholar_id'] !== '') ? (int)$_POST['scholar_id'] : null;
        $scholar_name = trim($_POST['scholar_name'] ?? '');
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
        $status = trim($_POST['status'] ?? 'Completed');
        if ($status === '') {
            $status = 'Completed';
        }

        $brand_id = getInsertBrandId($conn);
        $stmt = $conn->prepare("INSERT INTO monitoring (brand_id, scholar_id, scholar_name, parish, social_form, social_apostolate, formation, meeting, time_in, time_out, social_apostolate_time_in, social_apostolate_time_out, formation_time_in, formation_time_out, meeting_time_in, meeting_time_out, follow_up_date, remarks, status, year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ii" . str_repeat("s", 17) . "i", $brand_id, $scholar_id_val, $scholar_name, $parish, $social_form, $social_apostolate, $formation, $meeting, $time_in_val, $time_out_val, $social_apostolate_time_in_val, $social_apostolate_time_out_val, $formation_time_in_val, $formation_time_out_val, $meeting_time_in_val, $meeting_time_out_val, $follow_up_val, $remarks, $status, $selected_year);
        if ($stmt->execute()) {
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
        $status = trim($_POST['status'] ?? 'Completed');
        if ($status === '') {
            $status = 'Completed';
        }

        $brand_id = getInsertBrandId($conn);
        $stmt = $conn->prepare("UPDATE monitoring SET brand_id = COALESCE(brand_id, ?), scholar_id=?, scholar_name=?, social_form=?, social_apostolate=?, formation=?, meeting=?, time_in=?, time_out=?, social_apostolate_time_in=?, social_apostolate_time_out=?, formation_time_in=?, formation_time_out=?, meeting_time_in=?, meeting_time_out=?, follow_up_date=?, remarks=?, status=? WHERE id=? AND parish=?");
        $stmt->bind_param("ii" . str_repeat("s", 16) . "i" . "s", $brand_id, $scholar_id_val, $scholar_name, $social_form, $social_apostolate, $formation, $meeting, $time_in_val, $time_out_val, $social_apostolate_time_in_val, $social_apostolate_time_out_val, $formation_time_in_val, $formation_time_out_val, $meeting_time_in_val, $meeting_time_out_val, $follow_up_val, $remarks, $status, $id, $parish);
        if ($stmt->execute()) {
            header("Location: monitoring.php?year=$selected_year&msg=updated");
            exit();
        } else {
            $error = "Failed to update monitoring record. Please check your input and try again.";
        }
    }

    if (isset($_POST['delete_monitoring'])) {
        $id = (int)$_POST['delete_monitoring'];
        $stmt = $conn->prepare("DELETE FROM monitoring WHERE id = ? AND parish = ?");
        $stmt->bind_param("is", $id, $parish);
        $stmt->execute();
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

$monitoring_query = "SELECT m.*, s.school as scholar_school FROM monitoring m LEFT JOIN scholars s ON m.scholar_id = s.id WHERE m.parish = ? AND m.year = ?";
$params = [$parish, $selected_year];
$types = "si";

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

$stmt2 = $conn->prepare("SELECT id, name, parish, scholar_type FROM scholars WHERE parish = ? AND year = ? ORDER BY name ASC");
if ($stmt2) {
    $stmt2->bind_param("si", $parish, $selected_year);
    $stmt2->execute();
    $scholars_result = $stmt2->get_result();
} else {
    $scholars_result = null;
}

if ($action == 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt3 = $conn->prepare("SELECT * FROM monitoring WHERE id = ? AND parish = ?");
    if ($stmt3) {
        $stmt3->bind_param("is", $id, $parish);
        $stmt3->execute();
        $result = $stmt3->get_result();
        $mon = $result ? $result->fetch_assoc() : null;
    } else {
        $mon = null;
    }
    if (!$mon) {
        header("Location: monitoring.php?year=$selected_year");
        exit();
    }
    $stmt4 = $conn->prepare("SELECT id, name, parish, scholar_type FROM scholars WHERE parish = ? AND year = ? ORDER BY name ASC");
    if ($stmt4) {
        $stmt4->bind_param("si", $parish, $selected_year);
        $stmt4->execute();
        $scholars_result = $stmt4->get_result();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scholar Monitoring | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    </head>
<body>
    <?php $page_title = 'Scholar Monitoring'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_parish.php'; ?>

        <main class="main-content">

            <div class="content-area">
                <?php
                    $print_report_title = 'Scholar Monitoring Report - School Year ' . format_school_year($selected_year);
                    $print_report_meta = 'Parish: ' . $parish . ($month_label !== '' ? ' | ' . $month_label : '');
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
                                <a href="monitoring.php?action=add&year=<?php echo $selected_year; ?>" class="btn btn-primary">+ Add Monitoring</a>
                            </div>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Scholar</th>
                                    <th>Parish Involvement</th>
                                    <th>Social Apostolate</th>
                                    <th>Formation</th>
                                    <th>Meeting</th>
                                    <th>Status</th>
                                    <th>Follow Up</th>
                                    <th class="actions-col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($monitoring && $monitoring->num_rows > 0): ?>
                                    <?php while ($row = $monitoring->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['scholar_name']); ?></td>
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
                                            <td><span class="status-badge <?php echo $row['status'] == 'Completed' ? 'status-active' : ($row['status'] == 'Visited' ? 'status-planned' : ($row['status'] == 'Deferred' ? 'status-dropped' : 'status-planned')); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                            <td><?php echo $row['follow_up_date'] ? date('M d, Y', strtotime($row['follow_up_date'])) : '-'; ?></td>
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
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="8" class="empty-state"><div class="icon">&#128202;</div><p>No monitoring records for <?php echo $selected_year; ?></p><p><small>Click &quot;Add Monitoring&quot; to get started</small></p></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php elseif ($action == 'add' || $action == 'edit'): ?>
                    <div class="form-container">
                        <h2><?php echo $action == 'add' ? 'Add New Monitoring Record' : 'Edit Monitoring Record'; ?></h2>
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
                                        while ($s = $scholars_result->fetch_assoc()): ?>
                                            <option value="<?php echo $s['id']; ?>" data-name="<?php echo htmlspecialchars($s['name']); ?>" data-parish="<?php echo htmlspecialchars($s['parish'] ?? ''); ?>" data-scholar-type="<?php echo htmlspecialchars($s['scholar_type'] ?? ''); ?>" <?php echo ($action == 'edit' && $mon['scholar_id'] == $s['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                    <input type="hidden" name="scholar_name" id="scholar_name_input" value="<?php echo $action == 'edit' ? htmlspecialchars($mon['scholar_name']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Parish</label>
                                    <div id="parish_display" class="form-readonly set"><?php echo htmlspecialchars($parish); ?></div>
                                </div>
                                <div class="form-group">
                                    <label>Scholarship Grant</label>
                                    <div id="scholar_grant_display" class="form-readonly"><?php echo $action == 'edit' && !empty($mon['scholar_id']) ? 'Loading scholar grant...' : 'Select a scholar to view their scholarship grant.'; ?></div>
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
                                        <option value="Health &amp; Welfare" <?php echo ($action == 'edit' && ($mon['social_apostolate'] ?? '') == 'Health & Welfare') ? 'selected' : ''; ?>>Health &amp; Welfare</option>
                                        <option value="Student-Centered Outreach" <?php echo ($action == 'edit' && ($mon['social_apostolate'] ?? '') == 'Student-Centered Outreach') ? 'selected' : ''; ?>>Student-Centered Outreach</option>
                                        <option value="Service &amp; Charity" <?php echo ($action == 'edit' && ($mon['social_apostolate'] ?? '') == 'Service & Charity') ? 'selected' : ''; ?>>Service &amp; Charity</option>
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
                                <div class="form-group full-width">
                                    <label>Remarks</label>
                                    <textarea name="remarks" placeholder="e.g. Scholar is performing well in school. Family situation is stable."><?php echo $action == 'edit' ? htmlspecialchars($mon['remarks'] ?? '') : ''; ?></textarea>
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
        function computeMonitoringStatus() {
            var formation = document.getElementById('formation_input');
            var meeting = document.getElementById('meeting_input');
            var statusInput = document.getElementById('status_input');
            var statusDisplay = document.getElementById('status_display');
            if (!statusInput || !statusDisplay) return;

            var formationValue = formation ? formation.value : '';
            var meetingValue = meeting ? meeting.value : '';
            var status = formationValue === '' || meetingValue === ''
                ? 'Pending'
                : (formationValue === 'Absent' || meetingValue === 'Absent' ? 'In Progress' : 'Completed');

            statusInput.value = status;
            statusDisplay.textContent = status;
        }

        function autoFillScholar() {
            var sel = document.getElementById('scholar_select');
            if (!sel) return;
            var opt = sel.options[sel.selectedIndex];
            var nameInput = document.getElementById('scholar_name_input');
            var parishDisplay = document.getElementById('parish_display');
            var grantDisplay = document.getElementById('scholar_grant_display');
            if (opt && opt.value) {
                if (nameInput) nameInput.value = opt.getAttribute('data-name') || '';
                if (parishDisplay) {
                    parishDisplay.textContent = opt.getAttribute('data-parish') || '<?php echo htmlspecialchars($parish, ENT_QUOTES); ?>';
                }
                if (grantDisplay) {
                    var grant = opt.getAttribute('data-scholar-type') || '';
                    grantDisplay.textContent = grant || 'No scholarship grant recorded for this scholar.';
                    grantDisplay.classList.toggle('set', grant !== '');
                }
            } else {
                if (nameInput) nameInput.value = '';
                if (parishDisplay) parishDisplay.textContent = '<?php echo htmlspecialchars($parish, ENT_QUOTES); ?>';
                if (grantDisplay) {
                    grantDisplay.textContent = 'Select a scholar to view their scholarship grant.';
                    grantDisplay.classList.remove('set');
                }
            }
        }

        function toggleParishInvolvementOther() {
            var select = document.getElementById('parish_involvement_select');
            var other = document.getElementById('parish_involvement_other');
            var hidden = document.getElementById('parish_involvement_hidden');
            if (!select || !other || !hidden) return;
            var isOther = select.value === 'Other';
            other.style.display = isOther ? 'block' : 'none';
            hidden.value = isOther ? other.value : select.value;
        }

        document.addEventListener('input', function (event) {
            if (event.target && event.target.id === 'parish_involvement_other') {
                toggleParishInvolvementOther();
            }
        });
        document.addEventListener('submit', function () {
            toggleParishInvolvementOther();
        });
        toggleParishInvolvementOther();
        computeMonitoringStatus();
        autoFillScholar();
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
