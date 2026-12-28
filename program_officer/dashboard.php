<?php
require '../config/session.php';
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'program_officer') {
    header("Location: ../auth/login_program_officer.php");
    exit();
}

require '../config/db.php';
require '../config/scholars_functions.php';
require '../config/pending_approvals.php';

$is_finance = function_exists('isFinanceOfficer') && isFinanceOfficer();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $year = isset($_POST['year']) ? (int)$_POST['year'] : (int)date('Y');
    if (isset($_POST['dismiss_activity'])) {
        $key = (string)$_POST['dismiss_activity'];
        if (preg_match('/^(scholar|renewal|monitoring):\d+$/', $key)) {
            if (!isset($_SESSION['dismissed_activity']) || !is_array($_SESSION['dismissed_activity'])) {
                $_SESSION['dismissed_activity'] = [];
            }
            if (!in_array($key, $_SESSION['dismissed_activity'], true)) {
                $_SESSION['dismissed_activity'][] = $key;
            }
        }
        header("Location: dashboard.php?year=$year");
        exit();
    }
    if (isset($_POST['clear_activity'])) {
        $_SESSION['dismissed_activity'] = [];
        $_SESSION['activity_cleared_at'] = date('Y-m-d H:i:s');
        header("Location: dashboard.php?year=$year");
        exit();
    }
    if ($is_finance) {
        header("Location: dashboard.php");
        exit();
    }
    if (isset($_POST['undo_delete'])) {
        $undo = restoreDeletedScholar($conn, $_POST['undo_delete']);
        if ($undo['success']) {
            logActivity($conn, 'Scholar', 'Restored', 'Undid deletion of scholar "' . $undo['name'] . '"', $year);
            $msg = 'scholar_restored';
        } else {
            $msg = 'undo_failed';
        }
    } elseif (isset($_POST['approve_change'])) {
        $pchk = $conn->prepare("SELECT parish, action, scholar_id FROM pending_changes WHERE id = ?");
        $pchk->bind_param("i", $_POST['approve_change']);
        $pchk->execute();
        $prow = $pchk->get_result()->fetch_assoc();
        $pchk->close();
        $res = applyPendingChange($conn, (int)$_POST['approve_change']);
        if ($res['success'] && $prow) {
            logActivity($conn, 'Approval', 'Approved', "Approved {$prow['action']} change from {$prow['parish']}" . ($prow['scholar_id'] ? " (scholar #{$prow['scholar_id']})" : ''), $year);
        }
        $msg = $res['success'] ? 'approved' : 'approve_failed';
        $undo_param = ($res['success'] && $prow && ($prow['action'] ?? '') === 'delete' && !empty($res['undo_id']))
            ? '&undo_id=' . (int)$res['undo_id'] : '';
    } elseif (isset($_POST['reject_change'])) {
        $pchk = $conn->prepare("SELECT parish, action, scholar_id FROM pending_changes WHERE id = ?");
        $pchk->bind_param("i", $_POST['reject_change']);
        $pchk->execute();
        $prow = $pchk->get_result()->fetch_assoc();
        $pchk->close();
        rejectPendingChange($conn, (int)$_POST['reject_change']);
        if ($prow) {
            logActivity($conn, 'Approval', 'Rejected', "Rejected {$prow['action']} change from {$prow['parish']}", $year);
        }
        $msg = 'rejected';
    }
    if (!isset($msg)) { $msg = ''; }
    if (!isset($undo_param)) { $undo_param = ''; }
    header("Location: dashboard.php?year=$year&msg=$msg$undo_param");
    exit();
}

$msg_flash = isset($_GET['msg']) ? $_GET['msg'] : '';
$pending_approvals = getPendingApprovals($conn);

$brand_id = getCurrentBrandId();
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$prev_year = $selected_year - 1;

// --- Current year stats (prepared statements) ---
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status != 'Graduated' AND brand_id = ?");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$scholar_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status = 'Active' AND brand_id = ?");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$active_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status = 'Graduated' AND brand_id = ?");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$graduated_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status = 'Inactive' AND brand_id = ?");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$inactive_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status = 'New' AND brand_id = ?");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$new_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$status_total = $active_scholars + $inactive_scholars;

$type_breakdown = [];
$stmt = $conn->prepare("SELECT scholar_type, COUNT(*) AS cnt FROM scholars WHERE year = ? AND status != 'Graduated' AND brand_id = ? GROUP BY scholar_type ORDER BY cnt DESC");
$stmt->bind_param("ii", $selected_year, $brand_id);
$stmt->execute();
$tb_result = $stmt->get_result();
while ($trow = $tb_result->fetch_assoc()) {
    $tname = trim($trow['scholar_type'] ?? '');
    if ($tname === '') { $tname = 'Unspecified'; }
    $type_breakdown[$tname] = (int)$trow['cnt'];
}
$type_color_map = getScholarTypeColorMap(array_keys($type_breakdown));

$parish_breakdown = [];
$stmt = $conn->prepare("SELECT parish, COUNT(*) AS cnt FROM scholars WHERE year = ? AND status != 'Graduated' AND brand_id = ? GROUP BY parish ORDER BY cnt DESC, parish ASC");
$stmt->bind_param("ii", $selected_year, $brand_id);
$stmt->execute();
$pb_result = $stmt->get_result();
while ($prow = $pb_result->fetch_assoc()) {
    $pname = trim($prow['parish'] ?? '');
    if ($pname === '') { $pname = 'Unassigned'; }
    $parish_breakdown[] = ['name' => $pname, 'count' => (int)$prow['cnt']];
}

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM renewals WHERE year = ? AND brand_id = ?");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$renewal_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM monitoring WHERE year = ? AND brand_id = ?");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$monitoring_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM tuitions WHERE year = ? AND brand_id = ?");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$tui_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

// Tuition breakdown: one classification per tuition record (matches the Tuition page and chart)
$tui_paid = 0; $tui_partial = 0; $tui_unpaid = 0;
$stmt = $conn->prepare("SELECT payment_status, COUNT(*) AS cnt FROM tuitions WHERE year = ? AND brand_id = ? GROUP BY payment_status");
$stmt->bind_param("ii", $selected_year, $brand_id);
$stmt->execute();
$tui_result = $stmt->get_result();
while ($tui_row = $tui_result->fetch_assoc()) {
    $tui_status = $tui_row['payment_status'];
    $tui_cnt = (int)$tui_row['cnt'];
    if ($tui_status === 'Paid') { $tui_paid += $tui_cnt; }
    elseif ($tui_status === 'Partial') { $tui_partial += $tui_cnt; }
    else { $tui_unpaid += $tui_cnt; }
}
$tui_count = $tui_paid + $tui_partial + $tui_unpaid;

$stmt = $conn->prepare("SELECT (SELECT COUNT(*) FROM parishes) + (SELECT COUNT(DISTINCT parish_name) FROM parish_users WHERE parish_name NOT IN (SELECT name FROM parishes)) AS cnt");
$stmt->execute();
$parish_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

// --- Previous year stats (for trend comparison) ---
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status != 'Graduated' AND brand_id = ?");
$stmt->bind_param("ii", $prev_year, $brand_id); $stmt->execute();
$prev_scholar_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status = 'Active' AND brand_id = ?");
$stmt->bind_param("ii", $prev_year, $brand_id); $stmt->execute();
$prev_active_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status = 'Inactive' AND brand_id = ?");
$stmt->bind_param("ii", $prev_year, $brand_id); $stmt->execute();
$prev_inactive_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];
$prev_status_total = $prev_active_scholars + $prev_inactive_scholars;

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM renewals WHERE year = ? AND brand_id = ?");
$stmt->bind_param("ii", $prev_year, $brand_id); $stmt->execute();
$prev_renewal_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM monitoring WHERE year = ? AND brand_id = ?");
$stmt->bind_param("ii", $prev_year, $brand_id); $stmt->execute();
$prev_monitoring_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM tuitions WHERE year = ? AND brand_id = ?");
$stmt->bind_param("ii", $prev_year, $brand_id); $stmt->execute();
$prev_tui_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

function trend($cur, $prev) {
    if ($prev == 0) return $cur > 0 ? '+100' : '0';
    $pct = round(($cur - $prev) / $prev * 100);
    return ($pct >= 0 ? '+' : '') . $pct;
}

// --- Chart data ---
// Scholars by status
$chart_status_labels = [];
$chart_status_data = [];
$chart_status_colors = [];
$stmt = $conn->prepare("SELECT status, COUNT(*) as cnt FROM scholars WHERE year = ? AND brand_id = ? GROUP BY status ORDER BY cnt DESC");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $chart_status_labels[] = $row['status'];
    $chart_status_data[] = (int)$row['cnt'];
}
$color_map = getStatusColorMap($chart_status_labels);
foreach ($chart_status_labels as $lbl) {
    $chart_status_colors[] = $color_map[$lbl] ?? '#6b7280';
}

// Scholars by scholarship grant
$grant_options = getScholarGrantOptions($conn, $selected_year);
$grant_count_map = [];
foreach ($grant_options as $option) {
    $grant_count_map[$option['value']] = 0;
}
$stmt = $conn->prepare("SELECT scholar_type, COUNT(*) as cnt FROM scholars WHERE year = ? AND brand_id = ? GROUP BY scholar_type ORDER BY cnt DESC");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $type_name = trim($row['scholar_type'] ?? '');
    if ($type_name !== '') {
        $grant_count_map[$type_name] = (int)$row['cnt'];
    }
}
$chart_grant_labels = [];
$chart_grant_data = [];
$chart_grant_colors = [];
$grant_color_map = getScholarTypeColorMap(array_keys($grant_count_map));
foreach ($grant_options as $option) {
    $value = $option['value'];
    if (array_key_exists($value, $grant_count_map)) {
        $chart_grant_labels[] = $value;
        $chart_grant_data[] = (int)$grant_count_map[$value];
        $chart_grant_colors[] = $grant_color_map[$value] ?? '#6b7280';
    }
}
if (empty($chart_grant_labels)) {
    $chart_grant_labels[] = 'Unspecified';
    $chart_grant_data[] = 0;
    $chart_grant_colors[] = '#6b7280';
}

// Monthly monitoring
$chart_mon_month = [];
$chart_mon_count = [];
for ($m = 1; $m <= 12; $m++) {
    $chart_mon_month[] = date('M', mktime(0, 0, 0, $m, 1));
    $chart_mon_count[] = 0;
}
$stmt = $conn->prepare("SELECT MONTH(created_at) as m, COUNT(*) as cnt FROM monitoring WHERE year = ? AND brand_id = ? GROUP BY MONTH(created_at) ORDER BY m");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $chart_mon_count[(int)$row['m'] - 1] = (int)$row['cnt'];
}

// Tuition payment status
$chart_tui_labels = [];
$chart_tui_data = [];
$chart_tui_colors = ['#22c55e', '#f59e0b', '#ef4444'];
$stmt = $conn->prepare("SELECT payment_status, COUNT(*) as cnt FROM tuitions WHERE year = ? AND brand_id = ? GROUP BY payment_status ORDER BY FIELD(payment_status, 'Paid', 'Partial', 'Unpaid')");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $chart_tui_labels[] = $row['payment_status'];
    $chart_tui_data[] = (int)$row['cnt'];
}

// --- Recent activity feed ---
$activity = [];
$stmt = $conn->prepare("SELECT 'scholar' as type, id, name as title, school as detail, created_at FROM scholars WHERE year = ? AND brand_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $activity[] = $row;

$stmt = $conn->prepare("SELECT 'renewal' as type, r.id, CONCAT(s.name, ' - Renewal') as title, r.status as detail, r.created_at FROM renewals r LEFT JOIN scholars s ON r.scholar_id = s.id WHERE r.year = ? AND r.brand_id = ? ORDER BY r.created_at DESC LIMIT 5");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $activity[] = $row;

$stmt = $conn->prepare("SELECT 'monitoring' as type, id, CONCAT(scholar_name, ' - Monitoring') as title, parish as detail, created_at FROM monitoring WHERE year = ? AND brand_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("ii", $selected_year, $brand_id); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $activity[] = $row;

usort($activity, function ($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});
$activity = array_slice($activity, 0, 10);

// Apply per-user dismissals (session-based view preference)
$dismissed_activity = (isset($_SESSION['dismissed_activity']) && is_array($_SESSION['dismissed_activity'])) ? $_SESSION['dismissed_activity'] : [];
$activity_cleared_at = isset($_SESSION['activity_cleared_at']) ? $_SESSION['activity_cleared_at'] : '';
if ($activity_cleared_at !== '') {
    $cleared_ts = strtotime($activity_cleared_at);
    $activity = array_values(array_filter($activity, function ($a) use ($cleared_ts) {
        return strtotime($a['created_at']) > $cleared_ts;
    }));
}
if (!empty($dismissed_activity)) {
    $activity = array_values(array_filter($activity, function ($a) use ($dismissed_activity) {
        return !in_array($a['type'] . ':' . $a['id'], $dismissed_activity, true);
    }));
}

$year_range = getAcademicYearRange();

$message = '';
if (isset($_GET['msg']) && $_GET['msg'] == 'saved') $message = 'Settings saved successfully!';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
</head>
<body>
    <?php $page_title = 'Dashboard'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>

        <main class="main-content">
            <div class="content-area">
                <?php if ($msg_flash == 'approved'): ?>
                    <div class="alert-success">
                        Change approved and applied successfully.
                        <?php if (!empty($_GET['undo_id'])): ?>
                            <form method="POST" style="display:inline;margin-left:10px;">
                                <input type="hidden" name="year" value="<?php echo $selected_year; ?>">
                                <input type="hidden" name="undo_delete" value="<?php echo (int)$_GET['undo_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-primary">Undo Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php elseif ($msg_flash == 'scholar_restored'): ?>
                    <div class="alert-success">Scholar restored successfully.</div>
                <?php elseif ($msg_flash == 'undo_failed'): ?>
                    <div class="alert-error">Could not restore the deleted scholar.</div>
                <?php elseif ($msg_flash == 'approve_failed'): ?>
                    <div class="alert-error">Could not approve the change. It may have already been resolved.</div>
                <?php elseif ($msg_flash == 'rejected'): ?>
                    <div class="alert-error">Change rejected.</div>
                <?php endif; ?>
                <?php include __DIR__ . '/../partials/welcome_banner.php'; ?>
                <?php
                    $print_report_title = 'Dashboard Report - School Year ' . format_school_year($selected_year);
                    $print_report_meta = 'Program Overview';
                    include __DIR__ . '/../partials/print_header.php';
                ?>

                <?php if ($scholar_count == 0): ?>
                <div style="text-align:center;padding:60px 20px;background:var(--primary-darker,#fff);border-radius:16px;border:1px solid var(--accent,#e5e7eb);margin-bottom:24px;">
                    <div style="font-size:64px;margin-bottom:16px;">&#127891;</div>
                    <h2 style="color:var(--primary-light,#374151);margin:0 0 8px;font-size:24px;">Welcome to <?php echo htmlspecialchars(systemName()); ?>!</h2>
                    <p style="color:var(--primary-light,#6b7280);font-size:16px;margin:0 0 32px;max-width:500px;margin-left:auto;margin-right:auto;">Your scholarship management system is ready. Start by setting up your scholars, parishes, and scholarship types.</p>
                    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                        <?php if (!$is_finance): ?>
                        <a href="scholar_settings.php?year=<?php echo $selected_year; ?>" class="btn btn-primary" style="padding:12px 24px;font-size:15px;">Add Scholarship Types</a>
                        <a href="scholars.php?year=<?php echo $selected_year; ?>&action=add" class="btn btn-primary" style="padding:12px 24px;font-size:15px;">Add First Scholar</a>
                        <?php endif; ?>
                        <a href="parishes.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary" style="padding:12px 24px;font-size:15px;">Manage Parishes</a>
                    </div>
                </div>
                <?php else: ?>

                <div class="stats-grid">
                    <?php
                    $stat_links = [
                        'scholars' => 'scholars.php?year='.$selected_year,
                        'active' => 'scholars.php?year='.$selected_year.'&status=Active',
                        'inactive' => 'scholars.php?year='.$selected_year.'&status=Inactive',
                        'graduates' => 'graduates.php?year='.$selected_year,
                        'renewals' => 'renewals.php?year='.$selected_year,
                        'monitoring' => 'monitoring.php?year='.$selected_year,
                        'tuition' => 'tuition.php?year='.$selected_year,
                        'parishes' => 'parishes.php?year='.$selected_year,
                    ];
                    ?>
                    <a href="<?php echo $stat_links['scholars']; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 4v5c0 4.2-2.8 7.8-8 9-5.2-1.2-8-4.8-8-9V7l8-4Z"></path><path d="M9 12.5 11 14.5l4-4"></path></svg></div>
                        <h3><?php echo $scholar_count; ?></h3>
                        <p>Total Scholars</p>
                        <?php echo $prev_scholar_count > 0 ? '<span class="trend-badge '.(trend($scholar_count, $prev_scholar_count) >= 0 ? 'trend-up' : 'trend-down').'">'.trend($scholar_count, $prev_scholar_count).'% vs '.$prev_year.'</span>' : ''; ?>
                        <?php if (!empty($type_breakdown)): ?>
                        <p class="stat-breakdown">
                            <?php $first_type = true; foreach ($type_breakdown as $type_name => $type_cnt): ?>
                                <?php if (!$first_type): ?><span class="sb-sep">&middot;</span><?php endif; $first_type = false; ?>
                                <span style="color:<?php echo htmlspecialchars($type_color_map[$type_name] ?? '#6b7280'); ?>"><?php echo htmlspecialchars($type_name); ?> <b><?php echo $type_cnt; ?></b></span>
                            <?php endforeach; ?>
                        </p>
                        <?php endif; ?>
                    </a>
                    <a href="<?php echo $stat_links['scholars']; ?>&status=New" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#ecfdf5;color:#059669;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg></div>
                        <h3><?php echo $new_scholars; ?></h3>
                        <p>New Scholars</p>
                    </a>
                    <a href="<?php echo $stat_links['scholars']; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon green"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m8.5 12 2.5 2.5 4.5-5"></path></svg></div>
                        <h3><?php echo $status_total; ?></h3>
                        <p>Active &amp; Inactive</p>
                        <?php echo $prev_status_total > 0 ? '<span class="trend-badge '.(trend($status_total, $prev_status_total) >= 0 ? 'trend-up' : 'trend-down').'">'.trend($status_total, $prev_status_total).'% vs '.$prev_year.'</span>' : ''; ?>
                        <p class="stat-breakdown"><span class="sb-active">Active <b><?php echo $active_scholars; ?></b></span><span class="sb-sep">&middot;</span><span class="sb-inactive">Inactive <b><?php echo $inactive_scholars; ?></b></span></p>
                    </a>
                    <a href="<?php echo $stat_links['graduates']; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#dbeafe;color:#1e40af;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg></div>
                        <h3><?php echo $graduated_scholars; ?></h3>
                        <p>Graduates</p>
                    </a>
                    <a href="<?php echo $stat_links['renewals']; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#e0e7ff;color:#4f46e5;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"></path><path d="M9 7h6"></path><path d="M9 11h6"></path><path d="M9 15h4"></path></svg></div>
                        <h3><?php echo $renewal_count; ?></h3>
                        <p>Renewals</p>
                        <?php echo $prev_renewal_count > 0 ? '<span class="trend-badge '.(trend($renewal_count, $prev_renewal_count) >= 0 ? 'trend-up' : 'trend-down').'">'.trend($renewal_count, $prev_renewal_count).'% vs '.$prev_year.'</span>' : ''; ?>
                    </a>
                    <a href="<?php echo $stat_links['monitoring']; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#f0f9ff;color:#0ea5e9;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V9"></path><path d="M10 19V5"></path><path d="M16 19v-7"></path><path d="M22 19v-3"></path></svg></div>
                        <h3><?php echo $monitoring_count; ?></h3>
                        <p>Monitoring</p>
                        <?php echo $prev_monitoring_count > 0 ? '<span class="trend-badge '.(trend($monitoring_count, $prev_monitoring_count) >= 0 ? 'trend-up' : 'trend-down').'">'.trend($monitoring_count, $prev_monitoring_count).'% vs '.$prev_year.'</span>' : ''; ?>
                    </a>
                    <a href="<?php echo $stat_links['tuition']; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#d1fae5;color:#059669;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h18v10H3z"></path><path d="M3 10h18"></path><path d="M12 14a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"></path></svg></div>
                        <h3><?php echo $tui_count; ?></h3>
                        <p>Tuition</p>
                        <p class="stat-breakdown"><span class="sb-paid">Paid <b><?php echo $tui_paid; ?></b></span><span class="sb-sep">&middot;</span><span class="sb-partial">Partial <b><?php echo $tui_partial; ?></b></span><span class="sb-sep">&middot;</span><span class="sb-unpaid">Unpaid <b><?php echo $tui_unpaid; ?></b></span></p>
                    </a>
                    <a href="<?php echo $stat_links['parishes']; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#f3e8ff;color:#7c3aed;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21V9l9-6 9 6v12"></path><path d="M9 21v-6h6v6"></path></svg></div>
                        <h3><?php echo $parish_count; ?></h3>
                        <p>Parishes</p>
                        <?php if (!empty($parish_breakdown)):
                            $parish_visible = array_slice($parish_breakdown, 0, 3);
                            $parish_extra = array_slice($parish_breakdown, 3);
                            $parish_extra_title = '';
                            foreach ($parish_extra as $extra_row) {
                                $parish_extra_title .= ($parish_extra_title !== '' ? "\n" : '') . $extra_row['name'] . ' - ' . $extra_row['count'];
                            }
                        ?>
                        <p class="stat-breakdown"<?php echo $parish_extra_title !== '' ? ' title="' . htmlspecialchars($parish_extra_title, ENT_QUOTES) . '"' : ''; ?>>
                            <?php $first_parish = true; foreach ($parish_visible as $parish_row): ?>
                                <?php if (!$first_parish): ?><span class="sb-sep">&middot;</span><?php endif; $first_parish = false; ?>
                                <span><?php echo htmlspecialchars($parish_row['name']); ?> <b><?php echo $parish_row['count']; ?></b></span>
                            <?php endforeach; ?>
                            <?php if ($parish_extra): ?>
                                <?php if (!$first_parish): ?><span class="sb-sep">&middot;</span><?php endif; ?>
                                <span>+<?php echo count($parish_extra); ?> more</span>
                            <?php endif; ?>
                        </p>
                        <?php endif; ?>
                    </a>
                </div>

                <div class="charts-row">
                    <div class="chart-container">
                        <h3 class="chart-title">Scholars by Status</h3>
                        <canvas id="statusChart"></canvas>
                    </div>
                    <div class="chart-container">
                        <h3 class="chart-title">Scholars by Scholarship Incharge</h3>
                        <canvas id="grantChart"></canvas>
                    </div>
                    <div class="chart-container">
                        <h3 class="chart-title">Monthly Monitoring (<?php echo $selected_year; ?>)</h3>
                        <canvas id="monitoringChart"></canvas>
                    </div>
                    <div class="chart-container">
                        <h3 class="chart-title">Tuition Payment Status</h3>
                        <canvas id="tuitionChart"></canvas>
                    </div>
                </div>

                <?php if (!empty($pending_approvals)): ?>
                <div class="table-container" style="margin-top:24px;">
                    <div class="table-header">
                        <h2>Pending Parish Approvals</h2>
                        <span style="font-size:13px;color:#6b7280;"><?php echo count($pending_approvals); ?> change<?php echo count($pending_approvals) != 1 ? 's' : ''; ?> awaiting review</span>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Parish</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>Submitted</th>
                                <th class="actions-col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_approvals as $p): ?>
                            <?php
                                $payload = json_encode([
                                    'id' => $p['id'],
                                    'parish' => $p['parish'],
                                    'action' => $p['action'],
                                    'created' => date('M d, Y g:i A', strtotime($p['created_at'])),
                                    'data' => json_decode($p['data'] ?? '{}', true) ?: [],
                                ]);
                            ?>
                            <tr class="clickable-row" tabindex="0" role="button" aria-label="View change details" data-pending="<?php echo htmlspecialchars($payload, ENT_QUOTES); ?>">
                                <td><?php echo $p['id']; ?></td>
                                <td><?php echo htmlspecialchars($p['parish']); ?></td>
                                <td><span class="status-badge"><?php echo htmlspecialchars(ucfirst($p['action'])); ?></span></td>
                                <td><?php echo htmlspecialchars(pendingSummary($p)); ?></td>
                                <td><?php echo date('M d, g:i A', strtotime($p['created_at'])); ?></td>
                                <td class="actions" onclick="event.stopPropagation()">
                                    <?php if (!$is_finance): ?>
                                    <form method="POST" action="dashboard.php?year=<?php echo $selected_year; ?>" style="display:inline;" onsubmit="return confirm('Apply this change to the scholars list?');">
                                        <input type="hidden" name="year" value="<?php echo $selected_year; ?>">
                                        <input type="hidden" name="approve_change" value="<?php echo $p['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                    </form>
                                    <form method="POST" action="dashboard.php?year=<?php echo $selected_year; ?>" style="display:inline;" onsubmit="return confirm('Reject this change?');">
                                        <input type="hidden" name="year" value="<?php echo $selected_year; ?>">
                                        <input type="hidden" name="reject_change" value="<?php echo $p['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                                    </form>
                                    <?php else: ?>
                                    <span style="font-size:12px;color:#9ca3af;">View only</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div id="pendingModal" class="modal-backdrop" hidden>
                    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="pmTitle">
                        <div class="modal-head">
                            <h3 id="pmTitle">Change Details</h3>
                            <button type="button" class="modal-close" onclick="closePendingModal()" aria-label="Close">&times;</button>
                        </div>
                        <div class="modal-body" id="pmBody"></div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (count($activity) > 0): ?>
                <div class="table-container" style="margin-top:24px;">
                    <div class="table-header collapsible-header" role="button" tabindex="0" aria-expanded="false" aria-controls="activityFeed" onclick="toggleActivity()">
                        <h2>Recent Activity <span class="collapse-count"><?php echo count($activity); ?></span></h2>
                        <span style="display:flex;align-items:center;gap:8px;">
                            <form method="POST" action="dashboard.php?year=<?php echo $selected_year; ?>" style="display:inline;" onclick="event.stopPropagation()" onsubmit="return confirm('Clear all activity entries from your view?');">
                                <input type="hidden" name="year" value="<?php echo $selected_year; ?>">
                                <input type="hidden" name="clear_activity" value="1">
                                <button type="submit" class="btn btn-sm btn-secondary" title="Clear activity entries from your view">Clear</button>
                            </form>
                            <span class="collapse-chevron" aria-hidden="true">&#9660;</span>
                        </span>
                    </div>
                    <div class="activity-feed" id="activityFeed" hidden>
                        <?php foreach ($activity as $act): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <?php if ($act['type'] == 'scholar'): ?>
                                        <span style="background:#dbeafe;color:#2563eb;">&#127891;</span>
                                    <?php elseif ($act['type'] == 'renewal'): ?>
                                        <span style="background:#e0e7ff;color:#4f46e5;">&#128221;</span>
                                    <?php elseif ($act['type'] == 'monitoring'): ?>
                                        <span style="background:#f0f9ff;color:#0ea5e9;">&#128202;</span>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-content">
                                    <p class="activity-title"><?php echo htmlspecialchars($act['title']); ?></p>
                                    <p class="activity-detail"><?php echo htmlspecialchars($act['detail']); ?></p>
                                </div>
                                <div class="activity-time"><?php echo date('M d, g:i A', strtotime($act['created_at'])); ?></div>
                                <form method="POST" action="dashboard.php?year=<?php echo $selected_year; ?>" style="display:inline;margin-left:8px;" onclick="event.stopPropagation()">
                                    <input type="hidden" name="year" value="<?php echo $selected_year; ?>">
                                    <input type="hidden" name="dismiss_activity" value="<?php echo htmlspecialchars($act['type'] . ':' . $act['id'], ENT_QUOTES); ?>">
                                    <button type="submit" title="Dismiss this entry" aria-label="Dismiss this entry" style="background:none;border:none;color:#9ca3af;font-size:18px;line-height:1;cursor:pointer;padding:2px 6px;border-radius:6px;">&times;</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var hasStatus = document.getElementById('statusChart');
        var hasGrant = document.getElementById('grantChart');
        var hasMonitor = document.getElementById('monitoringChart');
        var hasTuition = document.getElementById('tuitionChart');

        if (hasStatus) new Chart(hasStatus, {
            type: 'doughnut',
            data: { labels: <?php echo json_encode($chart_status_labels); ?>, datasets: [{ data: <?php echo json_encode($chart_status_data); ?>, backgroundColor: <?php echo json_encode($chart_status_colors); ?>, borderWidth: 2, borderColor: '#ffffff' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { color: '#374151', padding: 16 } } } }
        });
        if (hasGrant) new Chart(hasGrant, {
            type: 'bar',
            data: { labels: <?php echo json_encode($chart_grant_labels); ?>, datasets: [{ label: 'Scholars', data: <?php echo json_encode($chart_grant_data); ?>, backgroundColor: <?php echo json_encode($chart_grant_colors); ?>, borderRadius: 4 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { ticks: { color: '#6b7280' }, grid: { color: 'rgba(0,0,0,0.06)' } }, y: { ticks: { color: '#6b7280', stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.06)' }, beginAtZero: true } } }
        });
        if (hasMonitor) new Chart(hasMonitor, {
            type: 'bar',
            data: { labels: <?php echo json_encode($chart_mon_month); ?>, datasets: [{ label: 'Monitoring Records', data: <?php echo json_encode($chart_mon_count); ?>, backgroundColor: '<?php echo systemThemeColor(); ?>', borderRadius: 4 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { ticks: { color: '#6b7280' }, grid: { color: 'rgba(0,0,0,0.06)' } }, y: { ticks: { color: '#6b7280', stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.06)' }, beginAtZero: true } } }
        });
        if (hasTuition) new Chart(hasTuition, {
            type: 'pie',
            data: { labels: <?php echo json_encode($chart_tui_labels); ?>, datasets: [{ data: <?php echo json_encode($chart_tui_data); ?>, backgroundColor: <?php echo json_encode($chart_tui_colors); ?>, borderWidth: 2, borderColor: '#ffffff' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { color: '#374151', padding: 16 } } } }
        });
    });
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

    (function () {
        var modal = document.getElementById('pendingModal');
        if (!modal) return;

        var body = document.getElementById('pmBody');
        var title = document.getElementById('pmTitle');

        var labels = {
            name: 'Name', age: 'Age', gender: 'Gender', contact: 'Contact',
            address: 'Address', school: 'School', program: 'Program',
            scholar_type: 'Scholar Type', year_level: 'Year Level', gpa: 'GPA',
            status: 'Status', parish: 'Parish', birthday: 'Birthday',
            guardian_name: 'Guardian', email: 'Email', remarks: 'Remarks',
            year: 'Year', school_year: 'School Year'
        };
        var skipKeys = { create_tuition: true, photo_path: true, requirements: true };
        var actionLabel = { add: 'Add Scholar', edit: 'Edit Scholar', delete: 'Delete Scholar' };

        function esc(s) { return s == null ? '' : String(s); }

        function prettyKey(key) {
            return key.replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
        }

        function fmtVal(val) {
            if (Array.isArray(val)) return val.join(', ');
            if (val !== null && typeof val === 'object') return JSON.stringify(val);
            return val;
        }

        function open(row) {
            var p;
            try { p = JSON.parse(row.getAttribute('data-pending')); } catch (e) { return; }
            var data = p.data || {};

            title.textContent = actionLabel[p.action] || 'Change Details';

            var html = '';
            html += '<div class="pm-meta">'
                + '<span class="pm-chip">#' + esc(p.id) + '</span>'
                + '<span class="pm-chip">' + esc(p.parish) + '</span>'
                + '<span class="pm-chip">' + esc(p.created) + '</span>'
                + '</div>';

            if (data.photo_path) {
                html += '<div class="pm-photo"><img src="' + esc(data.photo_path) + '" alt="Scholar photo"></div>';
            }

            var rows = '';
            var used = {};

            for (var key in labels) {
                if (!Object.prototype.hasOwnProperty.call(data, key)) continue;
                var val = data[key];
                if (val === null || val === '') continue;
                used[key] = true;
                rows += '<div class="pm-key">' + esc(labels[key]) + '</div>'
                      + '<div class="pm-val">' + esc(fmtVal(val)) + '</div>';
            }

            for (var k in data) {
                if (!Object.prototype.hasOwnProperty.call(data, k)) continue;
                if (used[k] || skipKeys[k]) continue;
                var v = data[k];
                if (v === null || v === '') continue;
                rows += '<div class="pm-key">' + esc(prettyKey(k)) + '</div>'
                      + '<div class="pm-val">' + esc(fmtVal(v)) + '</div>';
            }

            if (Array.isArray(data.requirements) && data.requirements.length) {
                rows += '<div class="pm-key">Requirements</div>'
                      + '<div class="pm-val">' + esc(data.requirements.join(', ')) + '</div>';
            }

            html += rows
                ? '<div class="pm-grid">' + rows + '</div>'
                : '<p class="pm-empty">No additional details were provided for this change.</p>';

            body.innerHTML = html;
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
        }

        window.closePendingModal = function () {
            modal.hidden = true;
            document.body.style.overflow = '';
        };

        var rows = document.querySelectorAll('.clickable-row');
        for (var i = 0; i < rows.length; i++) {
            (function (row) {
                row.addEventListener('click', function () { open(row); });
                row.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(row); }
                });
            })(rows[i]);
        }

        modal.addEventListener('click', function (e) {
            if (e.target === modal) window.closePendingModal();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.hidden) window.closePendingModal();
        });
    })();

    (function () {
        var feed = document.getElementById('activityFeed');
        var header = feed ? feed.previousElementSibling : null;

        window.toggleActivity = function () {
            if (!feed || !header) return;
            var willOpen = feed.hasAttribute('hidden');
            if (willOpen) { feed.removeAttribute('hidden'); } else { feed.setAttribute('hidden'); }
            header.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            header.classList.toggle('open', willOpen);
        };

        if (header) {
            header.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); window.toggleActivity(); }
            });
        }
    })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
</body>
</html>
