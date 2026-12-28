<?php
require '../config/session.php';
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'program_officer') {
    header("Location: ../auth/login_program_officer.php");
    exit();

}

require '../config/db.php';
require '../config/scholars_functions.php';
$brand_id = getCurrentBrandId();

$default_school_year = (int)(date('n') >= 7 ? date('Y') : date('Y') - 1);
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$year_range = getAcademicYearRange();
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

function buildGraduatesQuery($conn, $brand_id, $selected_year, $search) {
    $sql = "SELECT id, name, gender, contact, parish, school, program, scholar_type, year_level, year
            FROM scholars
            WHERE status = 'Graduated'";
    $params = [];
    if ($brand_id > 0) {
        $sql .= " AND brand_id = ?";
        $params[] = (int)$brand_id;
    }
    if ($selected_year > 0) {
        $sql .= " AND year = ?";
        $params[] = $selected_year;
    }
    if ($search !== '') {
        $sql .= " AND (name LIKE ? OR parish LIKE ? OR school LIKE ? OR program LIKE ?)";
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }
    $sql .= " ORDER BY year DESC, name ASC";
    return [$sql, $params];
}

if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    require_once __DIR__ . '/../app/2fa/bootstrap.php';
    tfa_require_export();
    require_once __DIR__ . '/../config/export_functions.php';
    list($sql, $params) = buildGraduatesQuery($conn, $brand_id, $selected_year, $search);
    $stmt = $conn->prepare($sql);
    $rows = null;
    if ($stmt) {
        if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        $stmt->execute();
        $rows = $stmt->get_result();
        $stmt->close();
    }
    $scope = $selected_year > 0 ? "AY" . ($selected_year + 1) : "AllYears";

    $filters = [];
    if ($selected_year > 0) $filters[] = 'School Year: ' . format_school_year($selected_year);
    if ($search !== '') $filters[] = 'Search: ' . $search;

    $columns = [
        ['label' => 'Scholar', 'width' => 190, 'align' => 'left'],
        ['label' => 'Gender', 'width' => 70, 'align' => 'center'],
        ['label' => 'Parish', 'width' => 175, 'align' => 'left'],
        ['label' => 'School', 'width' => 170, 'align' => 'left'],
        ['label' => 'Program', 'width' => 150, 'align' => 'left'],
        ['label' => 'Year Level', 'width' => 90, 'align' => 'center'],
        ['label' => 'Scholarship Year', 'width' => 110, 'align' => 'center'],
        ['label' => 'Scholarship Incharge', 'width' => 135, 'align' => 'left'],
        ['label' => 'Contact', 'width' => 115, 'align' => 'left'],
    ];

    excelExportStart(
        "Graduates_List_$scope.xls",
        'List of Graduates',
        $columns,
        [
            'sheet' => 'Graduates',
            'subtitle' => $selected_year > 0 ? 'School Year ' . format_school_year($selected_year) : 'All School Years',
            'filters' => $filters,
            'landscape' => true,
        ]
    );

    $total = 0;
    if ($rows) {
        while ($row = $rows->fetch_assoc()) {
            $total++;
            echo '<tr' . (($total % 2 === 0) ? ' class="row-alt"' : '') . '>';
            echo excelCell($row['name'], 'text', 'left', 'cell-name');
            echo excelCell($row['gender'] ?? '', 'text', 'center');
            echo excelCell($row['parish'] ?? '', 'text', 'left');
            echo excelCell($row['school'] ?? '', 'text', 'left');
            echo excelCell($row['program'] ?? '', 'text', 'left');
            echo excelCell($row['year_level'] ?? '', 'text', 'center');
            echo excelCell(format_school_year((int)$row['year']), 'text', 'center');
            echo excelCell($row['scholar_type'] ?? '', 'text', 'left');
            echo excelCell($row['contact'] ?? '', 'text', 'left');
            echo '</tr>';
        }
    }
    if ($total > 0) {
        echo '<tr class="total-row"><td colspan="' . count($columns) . '">TOTAL GRADUATES: ' . $total . '</td></tr>';
    } else {
        echo excelEmptyRow('No graduates found for the selected filters.');
    }
    excelExportEnd('Total graduates: ' . $total . ($selected_year > 0 ? '  |  School Year ' . format_school_year($selected_year) : ''));
    exit();
}

list($list_sql, $list_params) = buildGraduatesQuery($conn, $brand_id, $selected_year, $search);
$stmt = $conn->prepare($list_sql);
$graduates = null;
if ($stmt) {
    if ($list_params) $stmt->bind_param(str_repeat('s', count($list_params)), ...$list_params);
    $stmt->execute();
    $graduates = $stmt->get_result();
    $stmt->close();
}
$grad_count = $graduates ? $graduates->num_rows : 0;

$export_params = ['export' => 'excel', 'year' => $selected_year];
if ($search !== '') $export_params['q'] = $search;
$export_query = http_build_query($export_params);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List of Graduates | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    </head>
<body>
    <?php $page_title = 'List of Graduates'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>

        <main class="main-content">

            <div class="content-area">
                <?php
                    $print_report_title = 'List of Graduates' . ($selected_year > 0 ? ' - ' . format_school_year($selected_year) : '');
                    $print_report_meta = 'Graduate Scholars Report';
                    include __DIR__ . '/../partials/print_header.php';
                ?>

                <div class="table-container">
                    <div class="table-header">
                        <h2>Graduates (<?php echo $grad_count; ?>)</h2>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                            <form method="GET" action="graduates.php" style="display:flex;gap:6px;">
                                <input type="hidden" name="year" value="<?php echo $selected_year; ?>">
                                <input type="text" name="q" placeholder="Search name, parish, school..." value="<?php echo htmlspecialchars($search); ?>" style="padding:8px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:14px;min-width:220px;">
                                <button type="submit" class="btn btn-secondary">Search</button>
                                <?php if ($search !== ''): ?>
                                    <a href="graduates.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary">Clear</a>
                                <?php endif; ?>
                            </form>
                            <a href="graduates.php?<?php echo htmlspecialchars($export_query); ?>" class="btn btn-primary js-export-totp">Export Excel</a>

                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Scholar</th>
                                <th>Parish</th>
                                <th>School</th>
                                <th>Program</th>
                                <th>Year Level</th>
                                <th>Scholarship Year</th>
                                <th>Scholarship Incharge</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($graduates && $graduates->num_rows > 0): ?>
                                <?php while ($row = $graduates->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['parish'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['school'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['program'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['year_level'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars(format_school_year((int)$row['year'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['scholar_type'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['contact'] ?? '-'); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="8" class="empty-state"><div class="icon"><svg focusable="false" viewBox="0 0 24 24" width="20" height="20"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg></div><p>No graduates found<?php echo $search !== '' ? ' for "' . htmlspecialchars($search) . '"' : ''; ?></p><p><small>Scholars appear here once their status is set to "Graduated" in the Masterlist of Scholars</small></p></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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
    <script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
    <?php include __DIR__ . '/../partials/totp_export_modal.php'; ?>
</body>
</html>

