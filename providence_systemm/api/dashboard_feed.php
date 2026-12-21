<?php
// Real-time dashboard feed: returns JSON stats, trends and pending approvals.
require __DIR__ . '/../config/session.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_type'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthenticated']);
    exit();
}

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/pending_approvals.php';

$user_type = $_SESSION['user_type'];
$brand_id = getCurrentBrandId();
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$prev_year = $selected_year - 1;
$brand_filter = $brand_id > 0 ? " AND brand_id = ?" : "";

function feedCount($conn, $sql, $year, $brand_id) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) return 0;
    if ($brand_id > 0) { $stmt->bind_param("ii", $year, $brand_id); } else { $stmt->bind_param("i", $year); }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)($row['cnt'] ?? 0);
}

function feedTrendPct($cur, $prev) {
    if ($prev == 0) return $cur > 0 ? '+100' : '0';
    $pct = round(($cur - $prev) / $prev * 100);
    return ($pct >= 0 ? '+' : '') . $pct;
}

function feedTrend($cur, $prev, $prev_year) {
    return [
        'show' => $prev > 0,
        'up' => $cur >= $prev,
        'text' => feedTrendPct($cur, $prev) . '% vs ' . $prev_year,
    ];
}

$scholar_count     = feedCount($conn, "SELECT COUNT(*) cnt FROM scholars WHERE year = ? AND status != 'Graduated'$brand_filter", $selected_year, $brand_id);
$active_scholars   = feedCount($conn, "SELECT COUNT(*) cnt FROM scholars WHERE year = ? AND status = 'Active'$brand_filter", $selected_year, $brand_id);
$new_scholars       = feedCount($conn, "SELECT COUNT(*) cnt FROM scholars WHERE year = ? AND status = 'New'$brand_filter", $selected_year, $brand_id);
$inactive_scholars = feedCount($conn, "SELECT COUNT(*) cnt FROM scholars WHERE year = ? AND status = 'Inactive'$brand_filter", $selected_year, $brand_id);
$graduated_scholars = feedCount($conn, "SELECT COUNT(*) cnt FROM scholars WHERE year = ? AND status = 'Graduated'$brand_filter", $selected_year, $brand_id);
$renewal_count     = feedCount($conn, "SELECT COUNT(*) cnt FROM renewals WHERE year = ?$brand_filter AND (scholar_id IS NULL OR scholar_id NOT IN (SELECT id FROM scholars WHERE status = 'Graduated'))", $selected_year, $brand_id);
$monitoring_count  = feedCount($conn, "SELECT COUNT(*) cnt FROM monitoring WHERE year = ?$brand_filter AND (scholar_id IS NULL OR scholar_id NOT IN (SELECT id FROM scholars WHERE status = 'Graduated'))", $selected_year, $brand_id);
$tui_paid = $tui_partial = $tui_unpaid = 0;
$tui_brand_filter = $brand_id > 0 ? " AND brand_id = ?" : "";
$tui_stmt = $conn->prepare("SELECT payment_status, COUNT(*) AS cnt FROM tuitions WHERE year = ?$tui_brand_filter GROUP BY payment_status");
if ($tui_stmt) {
    if ($brand_id > 0) { $tui_stmt->bind_param("ii", $selected_year, $brand_id); } else { $tui_stmt->bind_param("i", $selected_year); }
    $tui_stmt->execute();
    $tui_res = $tui_stmt->get_result();
    while ($tui_res && ($tui_row = $tui_res->fetch_assoc())) {
        $tui_cnt = (int)$tui_row['cnt'];
        if ($tui_row['payment_status'] === 'Paid') { $tui_paid += $tui_cnt; }
        elseif ($tui_row['payment_status'] === 'Partial') { $tui_partial += $tui_cnt; }
        else { $tui_unpaid += $tui_cnt; }
    }
    $tui_stmt->close();
}
$tui_count = $tui_paid + $tui_partial + $tui_unpaid;

$parish_res = $conn->query("SELECT (SELECT COUNT(*) FROM parishes) + (SELECT COUNT(DISTINCT parish_name) FROM parish_users WHERE parish_name NOT IN (SELECT name FROM parishes)) AS cnt");
$parish_count = $parish_res ? (int)$parish_res->fetch_assoc()['cnt'] : 0;

$prev_scholar_count = feedCount($conn, "SELECT COUNT(*) cnt FROM scholars WHERE year = ? AND status != 'Graduated'$brand_filter", $prev_year, $brand_id);
$prev_active_scholars = feedCount($conn, "SELECT COUNT(*) cnt FROM scholars WHERE year = ? AND status = 'Active'$brand_filter", $prev_year, $brand_id);
$prev_new_scholars     = feedCount($conn, "SELECT COUNT(*) cnt FROM scholars WHERE year = ? AND status = 'New'$brand_filter", $prev_year, $brand_id);
$prev_inactive_scholars = feedCount($conn, "SELECT COUNT(*) cnt FROM scholars WHERE year = ? AND status = 'Inactive'$brand_filter", $prev_year, $brand_id);
$prev_renewal_count = feedCount($conn, "SELECT COUNT(*) cnt FROM renewals WHERE year = ?$brand_filter AND (scholar_id IS NULL OR scholar_id NOT IN (SELECT id FROM scholars WHERE status = 'Graduated'))", $prev_year, $brand_id);
$prev_monitoring_count = feedCount($conn, "SELECT COUNT(*) cnt FROM monitoring WHERE year = ?$brand_filter AND (scholar_id IS NULL OR scholar_id NOT IN (SELECT id FROM scholars WHERE status = 'Graduated'))", $prev_year, $brand_id);
$prev_tui_count = feedCount($conn, "SELECT COUNT(*) cnt FROM tuitions WHERE year = ?$tui_brand_filter", $prev_year, $brand_id);

$pending = [];
if ($user_type === 'program_officer' && !(function_exists('isFinanceOfficer') && isFinanceOfficer())) {
    foreach (getPendingApprovals($conn) as $p) {
        $pending[] = [
            'id' => (int)$p['id'],
            'parish' => $p['parish'],
            'action' => $p['action'],
            'summary' => pendingSummary($p),
            'created' => date('M d, g:i A', strtotime($p['created_at'])),
            'payload' => json_encode([
                'id' => $p['id'],
                'parish' => $p['parish'],
                'action' => $p['action'],
                'created' => date('M d, Y g:i A', strtotime($p['created_at'])),
                'data' => json_decode($p['data'] ?? '{}', true) ?: [],
            ]),
        ];
    }
}

echo json_encode([
    'ok' => true,
    'year' => $selected_year,
    'generated_at' => date('c'),
    'stats' => [
        'scholar_count' => $scholar_count,
        'active_scholars' => $active_scholars,
        'new_scholars' => $new_scholars,
        'inactive_scholars' => $inactive_scholars,
        'status_total' => $active_scholars + $inactive_scholars,
        'graduated_scholars' => $graduated_scholars,
        'renewal_count' => $renewal_count,
        'monitoring_count' => $monitoring_count,
        'tui_count' => $tui_count,
        'tui_paid' => $tui_paid,
        'tui_partial' => $tui_partial,
        'tui_unpaid' => $tui_unpaid,
        'parish_count' => $parish_count,
    ],
    'trends' => [
        'scholar_count' => feedTrend($scholar_count, $prev_scholar_count, $prev_year),
        'active_scholars' => feedTrend($active_scholars, $prev_active_scholars, $prev_year),
        'new_scholars' => feedTrend($new_scholars, $prev_new_scholars, $prev_year),
        'status_total' => feedTrend($active_scholars + $inactive_scholars, $prev_active_scholars + $prev_inactive_scholars, $prev_year),
        'inactive_scholars' => feedTrend($inactive_scholars, $prev_inactive_scholars, $prev_year),
        'renewal_count' => feedTrend($renewal_count, $prev_renewal_count, $prev_year),
        'monitoring_count' => feedTrend($monitoring_count, $prev_monitoring_count, $prev_year),
        'tui_count' => feedTrend($tui_count, $prev_tui_count, $prev_year),
    ],
    'pending' => $pending,
    'pending_count' => count($pending),
]);
