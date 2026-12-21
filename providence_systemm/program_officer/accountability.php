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

$f_module = isset($_GET['module']) ? trim($_GET['module']) : '';
$f_actor = isset($_GET['actor']) ? trim($_GET['actor']) : '';
$f_action = isset($_GET['act']) ? trim($_GET['act']) : '';
$f_search = isset($_GET['q']) ? trim($_GET['q']) : '';

$where = [];
$params = [];
$types = '';

if ($brand_id > 0) { $where[] = "l.brand_id = ?"; $params[] = $brand_id; $types .= 'i'; }
if ($f_module !== '') { $where[] = "l.module = ?"; $params[] = $f_module; $types .= 's'; }
if ($f_actor !== '') { $where[] = "l.actor = ?"; $params[] = $f_actor; $types .= 's'; }
if ($f_action !== '') { $where[] = "l.action = ?"; $params[] = $f_action; $types .= 's'; }
if ($f_search !== '') { $where[] = "l.details LIKE ?"; $params[] = '%' . $f_search . '%'; $types .= 's'; }
if ($selected_year > 0) { $where[] = "l.year = ?"; $params[] = $selected_year; $types .= 'i'; }

$where_sql = count($where) ? "WHERE " . implode(' AND ', $where) : "";

$count_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM activity_log l $where_sql");
if (count($where)) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$log_count = (int)($count_stmt->get_result()->fetch_assoc()['c'] ?? 0);
$count_stmt->close();

$per_page = 100;
$total_pages = max(1, (int)ceil($log_count / $per_page));
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) { $page = 1; }
if ($page > $total_pages) { $page = $total_pages; }
$offset = ($page - 1) * $per_page;

$sql = "SELECT l.*,
        CASE WHEN l.actor_role = 'parish' THEN COALESCE(NULLIF(pu.parish_name,''), l.actor)
             WHEN l.actor_role = 'program_officer' THEN COALESCE(NULLIF(o.full_name,''), o.username)
             ELSE l.actor END AS actor_name
        FROM activity_log l
        LEFT JOIN program_officers o ON o.username = l.actor AND l.actor_role = 'program_officer'
        LEFT JOIN parish_users pu ON pu.username = l.actor AND l.actor_role = 'parish'
        $where_sql
        ORDER BY l.created_at DESC, l.id DESC LIMIT ? OFFSET ?";

$data_params = $params;
$data_types = $types . 'ii';
$data_params[] = $per_page;
$data_params[] = $offset;

$stmt = $conn->prepare($sql);
$stmt->bind_param($data_types, ...$data_params);
$stmt->execute();
$logs = $stmt->get_result();

$scope_sql = $brand_id > 0 ? " WHERE brand_id = $brand_id" : "";
$year_sql = $selected_year > 0 ? ($scope_sql ? " AND" : " WHERE") . " year = $selected_year" : "";

$modules_list = [];
$mr = $conn->query("SELECT DISTINCT module FROM activity_log$scope_sql$year_sql ORDER BY module ASC");
if ($mr) { while ($r = $mr->fetch_assoc()) $modules_list[] = $r['module']; }

$actions_list = [];
$ar = $conn->query("SELECT DISTINCT action FROM activity_log$scope_sql$year_sql ORDER BY action ASC");
if ($ar) { while ($r = $ar->fetch_assoc()) $actions_list[] = $r['action']; }

$actors_list = [];
$actor_where = ($scope_sql ? $scope_sql . " AND" : " WHERE") . " actor IS NOT NULL" . ($selected_year > 0 ? " AND year = $selected_year" : "");
$at = $conn->query("SELECT actor FROM activity_log$actor_where GROUP BY actor ORDER BY actor ASC");
if ($at) { while ($r = $at->fetch_assoc()) $actors_list[] = $r['actor']; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    </head>
<body>
    <?php $page_title = 'Audit Log'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>

        <main class="main-content">

            <div class="content-area">
                <?php
                    $print_report_title = 'Accountability Report - School Year ' . format_school_year($selected_year);
                    $print_report_meta = 'Audit Log';
                    include __DIR__ . '/../partials/print_header.php';
                ?>

                <div class="table-container">
                    <div class="table-header">
                        <h2>Audit Log (<?php echo $log_count; ?>)</h2>
                    </div>
                    <form method="GET" style="display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;margin-bottom:16px;padding:14px 16px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;">
                        <input type="hidden" name="year" value="<?php echo $selected_year; ?>">
                        <div style="display:flex;flex-direction:column;gap:5px;">
                            <label for="fModule" style="font-weight:600;color:#374151;font-size:12px;">Module</label>
                            <select id="fModule" name="module" onchange="this.form.submit()" style="min-width:150px;padding:9px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;background:#fff;">
                                <option value="">All Modules</option>
                                <?php foreach ($modules_list as $m): ?>
                                    <option value="<?php echo htmlspecialchars($m); ?>" <?php echo $f_module == $m ? 'selected' : ''; ?>><?php echo htmlspecialchars($m); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:5px;">
                            <label for="fAction" style="font-weight:600;color:#374151;font-size:12px;">Action</label>
                            <select id="fAction" name="act" onchange="this.form.submit()" style="min-width:140px;padding:9px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;background:#fff;">
                                <option value="">All Actions</option>
                                <?php foreach ($actions_list as $a): ?>
                                    <option value="<?php echo htmlspecialchars($a); ?>" <?php echo $f_action == $a ? 'selected' : ''; ?>><?php echo htmlspecialchars($a); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:5px;">
                            <label for="fActor" style="font-weight:600;color:#374151;font-size:12px;">User</label>
                            <select id="fActor" name="actor" onchange="this.form.submit()" style="min-width:170px;padding:9px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;background:#fff;">
                                <option value="">All Users</option>
                                <?php foreach ($actors_list as $u): ?>
                                    <option value="<?php echo htmlspecialchars($u); ?>" <?php echo $f_actor == $u ? 'selected' : ''; ?>><?php echo htmlspecialchars($u); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:5px;">
                            <label for="fSearch" style="font-weight:600;color:#374151;font-size:12px;">Search</label>
                            <input type="text" id="fSearch" name="q" value="<?php echo htmlspecialchars($f_search); ?>" placeholder="Search details..." style="min-width:220px;padding:9px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;background:#fff;">
                        </div>
                        <div style="display:flex;gap:8px;">
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="accountability.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary" style="display:inline-flex;align-items:center;">Reset</a>
                        </div>
                    </form>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>When</th>
                                <th>Who</th>
                                <th>Role</th>
                                <th>Module</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>IP</th>
                                <th>Year</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($logs && $logs->num_rows > 0): ?>
                                <?php $i = $offset + 1; while ($row = $logs->fetch_assoc()): ?>
                                    <?php
                                        $action = $row['action'];
                                        if ($action === 'Approved' || $action === 'Added') { $badge = 'status-active'; }
                                        elseif ($action === 'Rejected' || $action === 'Deleted') { $badge = 'status-dropped'; }
                                        else { $badge = 'status-pending'; }
                                        $role_label = $row['actor_role'] === 'parish' ? 'Parish'
                                            : ($row['actor_role'] === 'program_officer' ? 'Program Officer' : ucfirst($row['actor_role']));
                                    ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td><?php echo date('M d, Y g:i A', strtotime($row['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['actor_name'] ?: ($row['actor'] ?: 'System')); ?></td>
                                        <td><?php echo htmlspecialchars($role_label); ?></td>
                                        <td><?php echo htmlspecialchars($row['module']); ?></td>
                                        <td><span class="status-badge <?php echo $badge; ?>"><?php echo htmlspecialchars($action); ?></span></td>
                                        <td><?php echo htmlspecialchars($row['details'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($row['ip_address'] ?? '') ?: '-'; ?></td>
                                        <td><?php echo $row['year'] ? htmlspecialchars($row['year']) : '-'; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="9" class="empty-state"><p>No activity recorded<?php echo $f_search || $f_module || $f_actor || $f_action ? ' matching your filters' : ''; ?>.</p></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <?php if ($total_pages > 1): ?>
                        <?php
                            $qs = $_GET;
                            $page_url = function ($p) use ($qs) { $qs['page'] = $p; return 'accountability.php?' . http_build_query($qs); };
                        ?>
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:14px 24px;border-top:1px solid #f1f5f9;flex-wrap:wrap;gap:10px;">
                                                            <span style="font-size:13px;color:#64748b;">Page <?php echo $page; ?> of <?php echo $total_pages; ?> &middot; <?php echo number_format($log_count); ?> record<?php echo $log_count === 1 ? '' : 's'; ?></span>
                            <div style="display:flex;gap:6px;">
                                <?php if ($page > 1): ?>
                                    <a href="<?php echo htmlspecialchars($page_url($page - 1)); ?>" class="btn btn-sm btn-secondary">&larr; Prev</a>
                                <?php endif; ?>
                                <?php if ($page < $total_pages): ?>
                                    <a href="<?php echo htmlspecialchars($page_url($page + 1)); ?>" class="btn btn-sm btn-secondary">Next &rarr;</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
</body>
</html>
