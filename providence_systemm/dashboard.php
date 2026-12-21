<?php
require 'config/session.php';
if (!isset($_SESSION['user_type'])) {
    header("Location: auth/login.php");
    exit();
}

if ($_SESSION['user_type'] === 'parish') {
    header("Location: parish/dashboard.php");
    exit();
}

if (function_exists('isFinanceOfficer') && isFinanceOfficer()) {
    header("Location: program_officer/dashboard.php");
    exit();
}


$user_type = $_SESSION['user_type'];
$username = $_SESSION['username'];

require 'config/db.php';

$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$brand_id = getCurrentBrandId();

// Stats queries (prepared statements)
$brand_filter = $brand_id > 0 ? " AND brand_id = ?" : "";

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status != 'Graduated'$brand_filter");
if ($brand_id > 0) { $stmt->bind_param("ii", $selected_year, $brand_id); } else { $stmt->bind_param("i", $selected_year); }
$stmt->execute();
$scholar_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status = 'New'$brand_filter");
if ($brand_id > 0) { $stmt->bind_param("ii", $selected_year, $brand_id); } else { $stmt->bind_param("i", $selected_year); }
$stmt->execute();
$new_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status = 'Graduated'$brand_filter");
if ($brand_id > 0) { $stmt->bind_param("ii", $selected_year, $brand_id); } else { $stmt->bind_param("i", $selected_year); }
$stmt->execute();
$graduated_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status = 'Active'$brand_filter");
if ($brand_id > 0) { $stmt->bind_param("ii", $selected_year, $brand_id); } else { $stmt->bind_param("i", $selected_year); }
$stmt->execute();
$active_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM scholars WHERE year = ? AND status = 'Inactive'$brand_filter");
if ($brand_id > 0) { $stmt->bind_param("ii", $selected_year, $brand_id); } else { $stmt->bind_param("i", $selected_year); }
$stmt->execute();
$inactive_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM renewals WHERE year = ?$brand_filter AND (scholar_id IS NULL OR scholar_id NOT IN (SELECT id FROM scholars WHERE status = 'Graduated'))");
if ($brand_id > 0) { $stmt->bind_param("ii", $selected_year, $brand_id); } else { $stmt->bind_param("i", $selected_year); }
$stmt->execute();
$renewal_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM monitoring WHERE year = ?$brand_filter AND (scholar_id IS NULL OR scholar_id NOT IN (SELECT id FROM scholars WHERE status = 'Graduated'))");
if ($brand_id > 0) { $stmt->bind_param("ii", $selected_year, $brand_id); } else { $stmt->bind_param("i", $selected_year); }
$stmt->execute();
$monitoring_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

// Tuition card: one classification per tuition record (matches the Tuition page and chart)
$tui_paid = 0; $tui_partial = 0; $tui_unpaid = 0;
$tui_brand_filter = $brand_id > 0 ? " AND brand_id = ?" : "";
$stmt = $conn->prepare("SELECT payment_status, COUNT(*) AS cnt FROM tuitions WHERE year = ?$tui_brand_filter GROUP BY payment_status");
if ($brand_id > 0) { $stmt->bind_param("ii", $selected_year, $brand_id); } else { $stmt->bind_param("i", $selected_year); }
$stmt->execute();
$tui_res = $stmt->get_result();
while ($tui_row = $tui_res->fetch_assoc()) {
    $tui_status = $tui_row['payment_status'];
    $tui_cnt = (int)$tui_row['cnt'];
    if ($tui_status === 'Paid') { $tui_paid += $tui_cnt; }
    elseif ($tui_status === 'Partial') { $tui_partial += $tui_cnt; }
    else { $tui_unpaid += $tui_cnt; }
}
$tui_count = $tui_paid + $tui_partial + $tui_unpaid;

// Scholar type breakdown (non-graduated, matches the Total Scholars count)
$type_breakdown = [];
$type_brand_filter = $brand_id > 0 ? " AND brand_id = $brand_id" : "";
$type_res = $conn->query("SELECT scholar_type, COUNT(*) AS cnt FROM scholars WHERE year = $selected_year AND status != 'Graduated'$type_brand_filter GROUP BY scholar_type ORDER BY cnt DESC");
if ($type_res) {
    while ($trow = $type_res->fetch_assoc()) {
        $tname = trim($trow['scholar_type'] ?? '');
        if ($tname === '') { $tname = 'Unspecified'; }
        $type_breakdown[$tname] = (int)$trow['cnt'];
    }
}
$type_color_map = getScholarTypeColorMap(array_keys($type_breakdown));

// Parishes and scholars per parish (non-graduated; blank = Unassigned)
$stmt = $conn->prepare("SELECT (SELECT COUNT(*) FROM parishes) + (SELECT COUNT(DISTINCT parish_name) FROM parish_users WHERE parish_name NOT IN (SELECT name FROM parishes)) AS cnt");
$stmt->execute();
$parish_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$parish_breakdown = [];
$parish_brand_filter = $brand_id > 0 ? " AND brand_id = $brand_id" : "";
$parish_res = $conn->query("SELECT parish, COUNT(*) AS cnt FROM scholars WHERE year = $selected_year AND status != 'Graduated'$parish_brand_filter GROUP BY parish ORDER BY cnt DESC, parish ASC");
if ($parish_res) {
    while ($prow = $parish_res->fetch_assoc()) {
        $pname = trim($prow['parish'] ?? '');
        if ($pname === '') { $pname = 'Unassigned'; }
        $parish_breakdown[] = ['name' => $pname, 'count' => (int)$prow['cnt']];
    }
}


$stmt = $conn->prepare("SELECT * FROM scholars WHERE year = ?$brand_filter ORDER BY created_at DESC LIMIT 5");
if ($brand_id > 0) { $stmt->bind_param("ii", $selected_year, $brand_id); } else { $stmt->bind_param("i", $selected_year); }
$stmt->execute();
$recent_scholars = $stmt->get_result();

$scholar_rows = $recent_scholars && $recent_scholars->num_rows > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    </head>
<body>
    <?php $page_title = 'Dashboard'; ?>
    <?php include __DIR__ . '/partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/partials/sidebar_admin.php'; ?>

        <main class="main-content">
            <div class="content-area">
                <?php include __DIR__ . '/partials/welcome_banner.php'; ?>
                <div class="stats-grid">
                    <?php if ($user_type == 'program_officer'): ?>
                    <a href="program_officer/scholars.php?year=<?php echo $selected_year; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 4v5c0 4.2-2.8 7.8-8 9-5.2-1.2-8-4.8-8-9V7l8-4Z"></path><path d="M9 12.5 11 14.5l4-4"></path></svg></div>
                        <h3 data-stat="scholar_count"><?php echo $scholar_count; ?></h3>
                        <p>Total Scholars</p>
                        <?php if (!empty($type_breakdown)): ?>
                        <p class="stat-breakdown">
                            <?php $first_type = true; foreach ($type_breakdown as $type_name => $type_cnt): ?>
                                <?php if (!$first_type): ?><span class="sb-sep">·</span><?php endif; $first_type = false; ?>
                                <span style="color:<?php echo htmlspecialchars($type_color_map[$type_name] ?? '#6b7280'); ?>"><?php echo htmlspecialchars($type_name); ?> <b><?php echo $type_cnt; ?></b></span>
                            <?php endforeach; ?>
                        </p>
                        <?php endif; ?>
                    </a>
                    <a href="program_officer/scholars.php?year=<?php echo $selected_year; ?>&status=New" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#ecfdf5;color:#059669;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg></div>
                        <h3 data-stat="new_scholars"><?php echo $new_scholars; ?></h3>
                        <p>New Scholars</p>
                    </a>
                    <a href="program_officer/scholars.php?year=<?php echo $selected_year; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon green"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m8.5 12 2.5 2.5 4.5-5"></path></svg></div>
                        <h3 data-stat="status_total"><?php echo $active_scholars + $inactive_scholars; ?></h3>
                        <p>Active &amp; Inactive</p>
                        <p class="stat-breakdown"><span class="sb-paid">Active <b data-stat="active_scholars"><?php echo $active_scholars; ?></b></span><span class="sb-sep">·</span><span class="sb-partial">Inactive <b data-stat="inactive_scholars"><?php echo $inactive_scholars; ?></b></span></p>
                    </a>
                    <a href="program_officer/graduates.php?year=<?php echo $selected_year; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#dbeafe;color:#1e40af;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg></div>
                        <h3 data-stat="graduated_scholars"><?php echo $graduated_scholars; ?></h3>
                        <p>Graduates</p>
                    </a>
                    <a href="program_officer/renewals.php?year=<?php echo $selected_year; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#fce7f3;color:#ec4899;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"></path><path d="M9 7h6"></path><path d="M9 11h6"></path><path d="M9 15h4"></path></svg></div>
                        <h3 data-stat="renewal_count"><?php echo $renewal_count; ?></h3>
                        <p>Renewals</p>
                    </a>
                    <a href="program_officer/monitoring.php?year=<?php echo $selected_year; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#e0e7ff;color:#4f46e5;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V9"></path><path d="M10 19V5"></path><path d="M16 19v-7"></path><path d="M22 19v-3"></path></svg></div>
                        <h3 data-stat="monitoring_count"><?php echo $monitoring_count; ?></h3>
                        <p>Monitoring</p>
                    </a>
                    <a href="program_officer/parishes.php?year=<?php echo $selected_year; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#f3e8ff;color:#7c3aed;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21V9l9-6 9 6v12"></path><path d="M9 21v-6h6v6"></path></svg></div>
                        <h3 data-stat="parish_count"><?php echo $parish_count; ?></h3>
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
                                <?php if (!$first_parish): ?><span class="sb-sep">·</span><?php endif; $first_parish = false; ?>
                                <span><?php echo htmlspecialchars($parish_row['name']); ?> <b><?php echo $parish_row['count']; ?></b></span>
                            <?php endforeach; ?>
                            <?php if ($parish_extra): ?>
                                <?php if (!$first_parish): ?><span class="sb-sep">·</span><?php endif; ?>
                                <span>+<?php echo count($parish_extra); ?> more</span>
                            <?php endif; ?>
                        </p>
                        <?php endif; ?>
                    </a>
                    <?php endif; ?>
                    <?php if ($user_type == 'program_officer'): ?>
                    <a href="program_officer/tuition.php?year=<?php echo $selected_year; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon" style="background:#d1fae5;color:#059669;"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h18v10H3z"></path><path d="M3 10h18"></path><path d="M12 14a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"></path></svg></div>
                        <h3 data-stat="tui_count"><?php echo $tui_count; ?></h3>
                        <p>Tuition</p>
                        <p class="stat-breakdown"><span class="sb-paid">Paid <b data-stat="tui_paid"><?php echo $tui_paid; ?></b></span><span class="sb-sep">·</span><span class="sb-partial">Partial <b data-stat="tui_partial"><?php echo $tui_partial; ?></b></span><span class="sb-sep">·</span><span class="sb-unpaid">Unpaid <b data-stat="tui_unpaid"><?php echo $tui_unpaid; ?></b></span></p>
                    </a>
                    <?php endif; ?>
                </div>

                <?php if ($user_type == 'program_officer'): ?>
                <div style="display: grid; grid-template-columns: 1fr; gap: 24px;">
                    <div class="table-container" style="max-width: 1000px; margin: 0 auto; width: 100%;">
                        <div class="table-header">
                            <h2>Recent Scholars</h2>
                            <a href="program_officer/scholars.php?year=<?php echo $selected_year; ?>" class="btn btn-sm btn-secondary">View All</a>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>School</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($scholar_rows): ?>
                                    <?php while ($row = $recent_scholars->fetch_assoc()): ?>
                                        <tr style="cursor:pointer;" onclick="window.location.href='program_officer/scholars.php?year=<?php echo $selected_year; ?>'">
                                            <td><a href="program_officer/scholars.php?year=<?php echo $selected_year; ?>" style="color:#1b5e20;text-decoration:underline;font-weight:500;"><?php echo htmlspecialchars($row['name']); ?></a></td>
                                            <td><?php echo htmlspecialchars($row['school']); ?></td>
                                            <td><span class="status-badge status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" style="text-align:center; padding: 30px;">No scholars added yet</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script>
    window.providenceFeed = {
        url: 'api/dashboard_feed.php',
        year: <?php echo (int)$selected_year; ?>,
        interval: 5000,
        features: { stats: true, pending: false }
    };
    </script>
    <script src="js/realtime.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/sidebar.js"></script>
</body>
</html>
