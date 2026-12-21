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

$pending_count = getParishPendingCount($conn, $parish);

$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM scholars WHERE parish = ? AND year = ? AND status != 'Graduated'");
$stmt->bind_param("si", $parish, $selected_year); $stmt->execute();
$scholar_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM scholars WHERE parish = ? AND year = ? AND status = 'Active'");
$stmt->bind_param("si", $parish, $selected_year); $stmt->execute();
$active_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM scholars WHERE parish = ? AND year = ? AND status = 'Inactive'");
$stmt->bind_param("si", $parish, $selected_year); $stmt->execute();
$inactive_scholars = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM monitoring WHERE parish = ? AND year = ?");
$stmt->bind_param("si", $parish, $selected_year); $stmt->execute();
$monitoring_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];

$grant_breakdown = [];
$stmt = $conn->prepare("SELECT scholar_type, COUNT(*) AS cnt FROM scholars WHERE parish = ? AND year = ? AND status != 'Graduated' AND scholar_type IS NOT NULL AND scholar_type != '' GROUP BY scholar_type ORDER BY cnt DESC");
$stmt->bind_param("si", $parish, $selected_year); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $grant_name = trim($row['scholar_type']);
    if ($grant_name !== '') {
        $grant_breakdown[$grant_name] = (int)$row['cnt'];
    }
}
$grant_breakdown_colors = getScholarTypeColorMap(array_keys($grant_breakdown));

// --- Chart data ---
$chart_status_labels = [];
$chart_status_data = [];
$chart_status_colors = [];
$stmt = $conn->prepare("SELECT status, COUNT(*) as cnt FROM scholars WHERE parish = ? AND year = ? GROUP BY status ORDER BY cnt DESC");
$stmt->bind_param("si", $parish, $selected_year); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $chart_status_labels[] = $row['status'];
    $chart_status_data[] = (int)$row['cnt'];
}
$color_map = getStatusColorMap($chart_status_labels);
foreach ($chart_status_labels as $lbl) {
    $chart_status_colors[] = $color_map[$lbl] ?? '#6b7280';
}

$grant_options = getScholarGrantOptions($conn, $selected_year);
$grant_count_map = [];
foreach ($grant_options as $option) {
    $grant_count_map[$option['value']] = 0;
}
$stmt = $conn->prepare("SELECT scholar_type, COUNT(*) as cnt FROM scholars WHERE parish = ? AND year = ? GROUP BY scholar_type ORDER BY cnt DESC");
$stmt->bind_param("si", $parish, $selected_year); $stmt->execute();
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

$chart_mon_month = [];
$chart_mon_count = [];
for ($m = 1; $m <= 12; $m++) {
    $chart_mon_month[] = date('M', mktime(0, 0, 0, $m, 1));
    $chart_mon_count[] = 0;
}
$stmt = $conn->prepare("SELECT MONTH(created_at) as m, COUNT(*) as cnt FROM monitoring WHERE parish = ? AND year = ? GROUP BY MONTH(created_at) ORDER BY m");
$stmt->bind_param("si", $parish, $selected_year); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $chart_mon_count[(int)$row['m'] - 1] = (int)$row['cnt'];
}

$chart_tui_labels = [];
$chart_tui_data = [];
$chart_tui_colors = ['#22c55e', '#f59e0b', '#ef4444'];
$stmt = $conn->prepare("SELECT t.payment_status, COUNT(*) as cnt FROM tuitions t LEFT JOIN scholars s ON t.scholar_id = s.id WHERE t.year = ? AND s.parish = ? GROUP BY t.payment_status ORDER BY FIELD(t.payment_status, 'Paid', 'Partial', 'Unpaid')");
$stmt->bind_param("is", $selected_year, $parish); $stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $chart_tui_labels[] = $row['payment_status'];
    $chart_tui_data[] = (int)$row['cnt'];
}

$stmt = $conn->prepare("SELECT * FROM scholars WHERE parish = ? AND year = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("si", $parish, $selected_year); $stmt->execute();
$recent = $stmt->get_result();
$scholar_rows = $recent && $recent->num_rows > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parish Dashboard | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    </head>
<body>
    <?php $page_title = 'Parish Dashboard'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_parish.php'; ?>

        <main class="main-content">

            <div class="content-area">
                <?php include __DIR__ . '/../partials/welcome_banner.php'; ?>
                <?php if ($pending_count > 0): ?>
                    <div class="alert-info" style="margin-bottom:16px;">You have <?php echo $pending_count; ?> change<?php echo $pending_count != 1 ? 's' : ''; ?> awaiting approval from the program officer. <a href="scholars.php?year=<?php echo $selected_year; ?>" style="color:inherit;font-weight:600;">View pending changes</a></div>
                <?php endif; ?>
                <?php
                    $print_report_title = 'Parish Dashboard Report - School Year ' . format_school_year($selected_year);
                    $print_report_meta = 'Parish Program Overview';
                    include __DIR__ . '/../partials/print_header.php';
                ?>
                <div class="stats-grid">
                    <a href="scholars.php?year=<?php echo $selected_year; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 4v5c0 4.2-2.8 7.8-8 9-5.2-1.2-8-4.8-8-9V7l8-4Z"></path><path d="M9 12.5 11 14.5l4-4"></path></svg></div>
                        <h3><?php echo $scholar_count; ?></h3>
                        <p>Total Scholars</p>
                        <?php if (!empty($grant_breakdown)): ?>
                        <p class="stat-breakdown">
                            <?php $first_grant = true; foreach ($grant_breakdown as $grant_name => $grant_cnt): ?>
                                <?php if (!$first_grant): ?><span class="sb-sep">&middot;</span><?php endif; $first_grant = false; ?>
                                <span style="color:<?php echo htmlspecialchars($grant_breakdown_colors[$grant_name] ?? '#6b7280'); ?>"><?php echo htmlspecialchars($grant_name); ?> <b><?php echo $grant_cnt; ?></b></span>
                            <?php endforeach; ?>
                        </p>
                        <?php endif; ?>
                    </a>
                    <a href="scholars.php?year=<?php echo $selected_year; ?>&status=Active" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;">
                        <div class="stat-icon green"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m8.5 12 2.5 2.5 4.5-5"></path></svg></div>
                        <h3><?php echo $active_scholars; ?></h3>
                        <p>Active Scholars</p>
                    </a>
                    <a href="scholars.php?year=<?php echo $selected_year; ?>&status=Inactive" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;">
                        <div class="stat-icon" style="background:#fef3c7;color:#d97706;"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v4"></path><path d="M12 16h.01"></path></svg></div>
                        <h3><?php echo $inactive_scholars; ?></h3>
                        <p>Inactive Scholars</p>
                    </a>
                    <a href="monitoring.php?year=<?php echo $selected_year; ?>" class="stat-card" style="text-decoration:none;display:block;cursor:pointer;transition:transform 0.2s,box-shadow 0.2s;">
                        <div class="stat-icon purple"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V9"></path><path d="M10 19V5"></path><path d="M16 19v-7"></path><path d="M22 19v-3"></path></svg></div>
                        <h3><?php echo $monitoring_count; ?></h3>
                        <p>Monitoring Records</p>
                    </a>
                </div>

                <div class="charts-row" style="margin-top: 24px;">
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

                <div style="display: grid; grid-template-columns: 1fr; gap: 24px;">
                    <div class="table-container" style="max-width: 1000px; margin: 0 auto; width: 100%;">
                        <div class="table-header">
                            <h2>Recent Scholars</h2>
                            <a href="scholars.php?year=<?php echo $selected_year; ?>" class="btn btn-sm btn-secondary">View All</a>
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
                                    <?php while ($row = $recent->fetch_assoc()): ?>
                                        <tr style="cursor:pointer;" onclick="window.location.href='scholars.php?year=<?php echo $selected_year; ?>'">
                                            <td><a href="scholars.php?year=<?php echo $selected_year; ?>" style="color:#1b5e20;text-decoration:none;font-weight:500;"><?php echo htmlspecialchars($row['name']); ?></a></td>
                                            <td><?php echo htmlspecialchars($row['school'] ?? ''); ?></td>
                                            <td><span class="status-badge status-<?php echo strtolower($row['status'] ?? ''); ?>"><?php echo htmlspecialchars($row['status'] ?? ''); ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" style="text-align:center; padding: 30px;">No scholars added yet</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($chart_status_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($chart_status_data); ?>,
                backgroundColor: <?php echo json_encode($chart_status_colors); ?>,
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: function (evt, items) {
                if (items.length > 0) {
                    var lbl = this.data.labels[items[0].index];
                    window.location.href = 'scholars.php?year=<?php echo $selected_year; ?>&status=' + encodeURIComponent(lbl);
                }
            },
            plugins: {
                legend: { position: 'bottom', labels: { color: '#374151', padding: 16 } }
            }
        }
    });

    new Chart(document.getElementById('grantChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chart_grant_labels); ?>,
            datasets: [{
                label: 'Scholars',
                data: <?php echo json_encode($chart_grant_data); ?>,
                backgroundColor: <?php echo json_encode($chart_grant_colors); ?>,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: function (evt, items) {
                if (items.length > 0) {
                    var lbl = this.data.labels[items[0].index];
                    window.location.href = 'scholars.php?year=<?php echo $selected_year; ?>&type=' + encodeURIComponent(lbl);
                }
            },
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { color: '#6b7280' }, grid: { color: 'rgba(0,0,0,0.06)' } },
                y: { ticks: { color: '#6b7280', stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.06)' }, beginAtZero: true }
            }
        }
    });

    new Chart(document.getElementById('monitoringChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chart_mon_month); ?>,
            datasets: [{
                label: 'Monitoring Records',
                data: <?php echo json_encode($chart_mon_count); ?>,
                backgroundColor: '<?php echo systemThemeColor(); ?>',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: function (evt, items) {
                if (items.length > 0) {
                    window.location.href = 'monitoring.php?year=<?php echo $selected_year; ?>&month=' + (items[0].index + 1);
                }
            },
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { color: '#6b7280' }, grid: { color: 'rgba(0,0,0,0.06)' } },
                y: { ticks: { color: '#6b7280', stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.06)' }, beginAtZero: true }
            }
        }
    });

    new Chart(document.getElementById('tuitionChart'), {
        type: 'pie',
        data: {
            labels: <?php echo json_encode($chart_tui_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($chart_tui_data); ?>,
                backgroundColor: <?php echo json_encode($chart_tui_colors); ?>,
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: function () {
                window.location.href = 'scholars.php?year=<?php echo $selected_year; ?>';
            },
            plugins: {
                legend: { position: 'bottom', labels: { color: '#374151', padding: 16 } }
            }
        }
    });
});
setInterval(function(){ location.reload(); }, 30000);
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
