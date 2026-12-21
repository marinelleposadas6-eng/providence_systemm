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
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';
$error = '';
$is_finance = function_exists('isFinanceOfficer') && isFinanceOfficer();
if ($is_finance) { $action = 'list'; }

if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    require_once __DIR__ . '/../config/export_functions.php';
    $er_stmt = $conn->prepare("SELECT r.*, s.name as scholar_name, s.school as scholar_school FROM renewals r LEFT JOIN scholars s ON r.scholar_id = s.id WHERE r.year = ? AND r.brand_id = ? ORDER BY r.created_at DESC");
    $export_renewals = null;
    if ($er_stmt) {
        $er_stmt->bind_param("ii", $selected_year, $brand_id);
        $er_stmt->execute();
        $export_renewals = $er_stmt->get_result();
    }

    $columns = [
        ['label' => 'Scholar', 'width' => 190, 'align' => 'left'],
        ['label' => 'Scholarship Grant', 'width' => 135, 'align' => 'left'],
        ['label' => 'Academic Year', 'width' => 110, 'align' => 'center'],
        ['label' => 'School', 'width' => 170, 'align' => 'left'],
        ['label' => 'Status', 'width' => 100, 'align' => 'center'],
        ['label' => 'Remarks', 'width' => 240, 'align' => 'left'],
        ['label' => 'Date Submitted', 'width' => 110, 'align' => 'center'],
    ];

    excelExportStart(
        "Renewals_Report_$selected_year.xls",
        'Renewals Report',
        $columns,
        [
            'sheet' => 'Renewals',
            'subtitle' => 'School Year ' . format_school_year($selected_year),
            'filters' => ['Year: ' . $selected_year],
            'landscape' => true,
        ]
    );

    $count = 0;
    if ($export_renewals) {
        while ($row = $export_renewals->fetch_assoc()) {
            $count++;
            $academic_year = (int)$row['school_year_from'] . ' - ' . (int)$row['school_year_to'];
            echo '<tr' . (($count % 2 === 0) ? ' class="row-alt"' : '') . '>';
            echo excelCell($row['scholar_name'] ?? 'N/A', 'text', 'left', 'cell-name');
            echo excelCell($row['scholar_type'] ?? '', 'text', 'left');
            echo excelCell($academic_year, 'text', 'center');
            echo excelCell($row['scholar_school'] ?? '', 'text', 'left');
            echo excelCell($row['status'] ?? '', 'text', 'center', excelStatusClass($row['status'] ?? ''));
            echo excelCell($row['remarks'] ?? '', 'text', 'left', 'cell-wrap');
            echo excelCell($row['created_at'] ?? '', 'date');
            echo '</tr>';
        }
    }
    if ($count === 0) echo excelEmptyRow('No renewals found for this school year.');

    excelExportEnd('Total renewals: ' . $count . '  |  School Year ' . format_school_year($selected_year));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($is_finance) {
        header("Location: renewals.php?year=$selected_year");
        exit();
    }
    if (isset($_POST['add_renewal'])) {
        $scholar_id = (int)$_POST['scholar_id'];
        $school_year = !empty($_POST['school_year']) ? (int)$_POST['school_year'] : $selected_year;
        $sy_from = $school_year;
        $sy_to = $school_year + 1;
        $status = ($_POST['status'] ?? '') === 'Complete' ? 'Complete' : 'Incomplete';
        $scholar_type = trim($_POST['scholar_type'] ?? '');
        $reqs = isset($_POST['requirements']) && is_array($_POST['requirements']) ? array_values(array_filter($_POST['requirements'], 'is_string')) : [];
        $requirements = $reqs ? json_encode($reqs) : null;
        $remarks = '';

        $stmt = $conn->prepare("INSERT INTO renewals (brand_id, scholar_id, scholar_type, school_year_from, school_year_to, status, remarks, requirements, year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissssssi", $brand_id, $scholar_id, $scholar_type, $sy_from, $sy_to, $status, $remarks, $requirements, $selected_year);
        if ($stmt->execute()) {
            logActivity($conn, 'Renewal', 'Added', "Added renewal for scholar #$scholar_id ($sy_from-$sy_to)", $selected_year);
            header("Location: renewals.php?year=$selected_year&msg=added");
            exit();

        } else {
            $error = "Failed to add renewal. Please check your input and try again.";
        }
    }

    if (isset($_POST['edit_renewal'])) {
        $id = (int)$_POST['id'];
        $scholar_id = (int)$_POST['scholar_id'];
        $school_year = !empty($_POST['school_year']) ? (int)$_POST['school_year'] : $selected_year;
        $sy_from = $school_year;
        $sy_to = $school_year + 1;
        $status = ($_POST['status'] ?? '') === 'Complete' ? 'Complete' : 'Incomplete';
        $scholar_type = trim($_POST['scholar_type'] ?? '');
        $reqs = isset($_POST['requirements']) && is_array($_POST['requirements']) ? array_values(array_filter($_POST['requirements'], 'is_string')) : [];
        $requirements = $reqs ? json_encode($reqs) : null;
        $remarks = '';

        $stmt = $conn->prepare("UPDATE renewals SET scholar_id=?, scholar_type=?, school_year_from=?, school_year_to=?, status=?, remarks=?, requirements=? WHERE id=?");
        $stmt->bind_param("issssssi", $scholar_id, $scholar_type, $sy_from, $sy_to, $status, $remarks, $requirements, $id);
        if ($stmt->execute()) {
            logActivity($conn, 'Renewal', 'Updated', "Updated renewal #$id for scholar #$scholar_id", $selected_year);
            header("Location: renewals.php?year=$selected_year&msg=updated");
            exit();

        } else {
            $error = "Failed to update renewal. Please check your input and try again.";
        }
    }

    if (isset($_POST['delete_renewal'])) {
        $id = (int)$_POST['delete_renewal'];
        $chk = $conn->query("SELECT scholar_id FROM renewals WHERE id = $id");
        $del_info = $chk ? $chk->fetch_assoc() : null;
        $stmt = $conn->prepare("DELETE FROM renewals WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        logActivity($conn, 'Renewal', 'Deleted', "Deleted renewal #$id" . ($del_info ? " for scholar #{$del_info['scholar_id']}" : ''), $selected_year);
        header("Location: renewals.php?year=$selected_year&msg=deleted");
        exit();

    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'added') $message = 'Renewal added successfully!';
    if ($_GET['msg'] == 'updated') $message = 'Renewal updated successfully!';
    if ($_GET['msg'] == 'deleted') $message = 'Renewal deleted successfully!';
}

$renewals = $conn->query("SELECT r.*, s.name as scholar_name, s.school as scholar_school FROM renewals r LEFT JOIN scholars s ON r.scholar_id = s.id WHERE r.year = $selected_year AND r.brand_id = $brand_id ORDER BY r.created_at DESC");
$renewal_count = $renewals ? $renewals->num_rows : 0;

$scholars_result = $conn->query("SELECT id, name, scholar_type, parish FROM scholars WHERE year = $selected_year AND brand_id = $brand_id ORDER BY name ASC");

$scholar_types_result = $conn->query("SELECT id, name FROM scholar_types WHERE year = $selected_year AND brand_id = $brand_id ORDER BY name ASC");

$type_requirements = [];
$tr_stmt = $conn->prepare("SELECT st.name AS type_name, str.requirement, str.category AS req_category FROM scholar_type_requirements str JOIN scholar_types st ON str.scholar_type_id = st.id WHERE st.year = ?" . ($brand_id > 0 ? " AND st.brand_id = ?" : "") . " ORDER BY st.name, str.id ASC");
if ($tr_stmt) {
    if ($brand_id > 0) {
        $tr_stmt->bind_param("ii", $selected_year, $brand_id);
    } else {
        $tr_stmt->bind_param("i", $selected_year);
    }
    $tr_stmt->execute();
    $tr_res = $tr_stmt->get_result();
    while ($rr = $tr_res->fetch_assoc()) {
        $type_requirements[] = $rr;
    }
    $tr_stmt->close();
}

$renewal = null;
$scholars_result2 = null;
$edit_requirements = [];
if ($action == 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $result = $conn->query("SELECT * FROM renewals WHERE id = $id");
    $renewal = $result ? $result->fetch_assoc() : null;
    if (!$renewal) {
        header("Location: renewals.php?year=$selected_year");
        exit();

    }
    if (!empty($renewal['requirements'])) {
        $decoded = json_decode($renewal['requirements'], true);
        if (is_array($decoded)) $edit_requirements = $decoded;
    }
    if (empty($renewal['scholar_type'])) {
        $st_row = $conn->query("SELECT scholar_type FROM scholars WHERE id = " . (int)$renewal['scholar_id'])->fetch_assoc();
        if ($st_row) $renewal['scholar_type'] = $st_row['scholar_type'];
    }
    $scholars_result2 = $conn->query("SELECT id, name, scholar_type, parish FROM scholars WHERE year = $selected_year AND brand_id = $brand_id ORDER BY name ASC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Renewal Form | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    <style>
        #renewalRequirements {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: 20px;
            margin-top: 10px;
        }
        #renewalRequirements .req-group {
            flex: 1 1 240px;
            min-width: 220px;
        }
        #renewalRequirements .req-group-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
        }
        #renewalRequirements .checkbox-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        #renewalRequirements .checkbox-label {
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
        #renewalRequirements .checkbox-label:hover { border-color: #cbd5e1; background: #f1f5f9; }
        #renewalRequirements .checkbox-label input[type="checkbox"] {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }
        .grant-display {
            display: block;
            padding: 9px 12px;
            border-radius: 8px;
            background: #f1f5f9;
            border: 1px dashed #cbd5e1;
            color: #64748b;
            font-size: 13px;
            font-style: italic;
        }
        .grant-display.set {
            background: #eef7ee;
            border: 1px solid #c8e6c9;
            color: #1b5e20;
            font-style: normal;
            font-weight: 600;
        }
        .status-display {
            display: inline-block;
            padding: 7px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .status-display.complete {
            background: #dcfce7;
            color: #15803d;
            border-color: #bbf7d0;
        }
    </style>
    </head>
<body>
    <?php $page_title = 'Renewal Form'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>

        <main class="main-content">

            <div class="content-area">
                <?php
                    $print_report_title = 'Renewals Report - ' . format_school_year($selected_year);
                    $print_report_meta = 'Scholarship Renewal Records';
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
                            <h2>Renewal Forms</h2>
                            <div style="display:flex;gap:8px;">
                                <a href="renewals.php?export=excel&year=<?php echo $selected_year; ?>" class="btn btn-success">&#9654; Export Excel</a>
                                <?php if (!$is_finance): ?>
                                <a href="renewals.php?action=add&year=<?php echo $selected_year; ?>" class="btn btn-primary">+ Add Renewal</a>
                                <?php endif; ?>
                            </div>

                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Scholar</th>
                                    <th>Scholarship Grant</th>
                                    <th>Academic Year</th>
                                    <th>School</th>
                                    <th>Status</th>
                                    <th>Remarks</th>
                                    <th>Date</th>
                                    <?php if (!$is_finance): ?><th class="actions-col">Actions</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($renewals && $renewals->num_rows > 0): ?>
                                    <?php while ($row = $renewals->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['scholar_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($row['scholar_type'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($row['school_year_from']); ?> - <?php echo htmlspecialchars($row['school_year_to']); ?></td>
                                            <td><?php echo htmlspecialchars($row['scholar_school'] ?? 'N/A'); ?></td>
                                            <td><span class="status-badge <?php echo $row['status'] === 'Complete' ? 'status-active' : 'status-planned'; ?>"><?php echo $row['status']; ?></span></td>
                                            <td><?php echo htmlspecialchars($row['remarks'] ? substr($row['remarks'], 0, 40) . (strlen($row['remarks']) > 40 ? '...' : '') : '-'); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                            <?php if (!$is_finance): ?>
                                            <td class="actions">
                                                <div class="actions-menu">
                                                    <button type="button" class="actions-toggle" aria-haspopup="true" aria-expanded="false" aria-label="Actions" onclick="toggleActionsMenu(this, event)"><i class="fa fa-ellipsis-vertical"></i></button>
                                                    <div class="actions-dropdown">
                                                        <a href="renewals.php?action=edit&id=<?php echo $row['id']; ?>&year=<?php echo $selected_year; ?>" class="actions-item"><i class="fa fa-pen"></i> Edit</a>
                                                        <form method="POST" onsubmit="return confirm('Delete this renewal?');">
                                                            <button type="submit" name="delete_renewal" value="<?php echo $row['id']; ?>" class="actions-item actions-item-danger"><i class="fa fa-trash"></i> Delete</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="<?php echo $is_finance ? 7 : 8; ?>" class="empty-state"><div class="icon"><svg focusable="false" viewBox="0 0 24 24" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"></path></svg></div><p>No renewals for <?php echo $selected_year; ?></p><p><small>Click "Add Renewal" to get started</small></p></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php elseif ($action == 'add' || $action == 'edit'): ?>
                    <div class="form-container">
                        <h2><?php echo $action == 'add' ? 'Add New Renewal' : 'Edit Renewal'; ?></h2>
                        <form method="POST" action="renewals.php?year=<?php echo $selected_year; ?>">
                            <?php if ($action == 'edit'): ?>
                                <input type="hidden" name="id" value="<?php echo $renewal['id']; ?>">
                            <?php endif; ?>
                            <input type="hidden" name="school_year" value="<?php echo $selected_year; ?>">

                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Scholar *</label>
                                    <select name="scholar_id" id="renewalScholar" required>
                                        <option value="">-- Select Scholar --</option>
                                        <?php
                                        $sel = $action == 'edit' ? $scholars_result2 : $scholars_result;
                                        while ($s = $sel->fetch_assoc()): ?>
                                            <option value="<?php echo $s['id']; ?>" data-type="<?php echo htmlspecialchars($s['scholar_type'] ?? ''); ?>" data-parish="<?php echo htmlspecialchars($s['parish'] ?? ''); ?>" <?php echo ($action == 'edit' && $renewal['scholar_id'] == $s['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Scholarship Grant</label>
                                    <select name="scholar_type" id="renewalScholarType" style="display:none;">
                                        <option value="">-- Select Scholarship Grant --</option>
                                        <?php if ($scholar_types_result): while ($t = $scholar_types_result->fetch_assoc()): ?>
                                            <option value="<?php echo htmlspecialchars($t['name']); ?>" <?php echo ($action == 'edit' && ($renewal['scholar_type'] ?? '') === $t['name']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['name']); ?></option>
                                        <?php endwhile; endif; ?>
                                    </select>
                                    <div id="renewalScholarTypeDisplay" class="grant-display">Select a scholar to view their scholarship grant.</div>
                                </div>
                                <div class="form-group">
                                    <label>Parish</label>
                                    <div id="renewalParishDisplay" class="grant-display">Select a scholar to view their parish.</div>
                                </div>
                                <div class="form-group">
                                    <label>Status</label>
                                    <input type="hidden" name="status" id="renewalStatusInput" value="Incomplete">
                                    <div id="renewalStatusDisplay" class="status-display">Incomplete</div>
                                </div>
                            </div>

                            <div class="requirements-section">
                                <label class="section-title">Requirements Checklist</label>
                                <div id="renewalRequirements">
                                    <p style="color:#6b7280;font-size:13px;">Select a Scholarship Grant to load requirements.</p>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="<?php echo $action == 'add' ? 'add_renewal' : 'edit_renewal'; ?>" class="btn btn-success"><?php echo $action == 'add' ? 'Add Renewal' : 'Update Renewal'; ?></button>
                                <a href="renewals.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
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
    <script>
    (function () {
        var typeSelect = document.getElementById('renewalScholarType');
        var typeDisplay = document.getElementById('renewalScholarTypeDisplay');
        var parishDisplay = document.getElementById('renewalParishDisplay');
        var scholarSelect = document.getElementById('renewalScholar');
        var checklist = document.getElementById('renewalRequirements');
        var statusInput = document.getElementById('renewalStatusInput');
        var statusDisplay = document.getElementById('renewalStatusDisplay');
        if (!typeSelect || !checklist) return;

        var allRequirements = <?php echo json_encode($type_requirements); ?>;
        var selectedReqs = <?php
            $sr = [];
            if (isset($edit_requirements)) {
                if (is_array($edit_requirements) && !empty($edit_requirements)) {
                    $first = reset($edit_requirements);
                    if (is_array($first) && array_key_exists('requirement', $first)) {
                        $sr = array_values(array_column($edit_requirements, 'requirement'));
                    } elseif (is_array($first)) {
                        $sr = array_values($edit_requirements);
                    } else {
                        $sr = array_values($edit_requirements);
                    }
                }
            }
            echo json_encode(array_values(array_filter($sr, 'is_string')));
        ?>;

        function updateStatus() {
            if (!statusInput || !statusDisplay) return;
            var boxes = checklist.querySelectorAll('input[type="checkbox"]');
            var total = boxes.length;
            var checked = 0;
            for (var i = 0; i < boxes.length; i++) { if (boxes[i].checked) checked++; }

            var complete = total > 0 && checked === total;
            statusInput.value = complete ? 'Complete' : 'Incomplete';
            statusDisplay.textContent = complete ? 'Complete' : 'Incomplete';
            statusDisplay.className = 'status-display' + (complete ? ' complete' : '');
        }

        function updateParish() {
            if (!parishDisplay || !scholarSelect) return;
            var opt = scholarSelect.options[scholarSelect.selectedIndex];
            var p = opt ? (opt.getAttribute('data-parish') || '') : '';
            if (!p) {
                parishDisplay.textContent = 'Select a scholar to view their parish.';
                parishDisplay.classList.remove('set');
            } else {
                parishDisplay.textContent = p;
                parishDisplay.classList.add('set');
            }
        }

        function renderCheckboxes(requirements) {
            var seen = {};
            var unique = requirements.filter(function (r) {
                if (seen[r.requirement]) return false;
                seen[r.requirement] = true;
                return true;
            });
            if (unique.length === 0) {
                checklist.innerHTML = '<p style="color:#6b7280;font-size:13px;">No requirements defined for this scholarship grant.</p>';
                updateStatus();
                return;
            }

            var groups = {};
            var order = [];
            unique.forEach(function (req) {
                var cat = (req.req_category && req.req_category.trim()) ? req.req_category.trim() : 'Other';
                if (!groups[cat]) { groups[cat] = []; order.push(cat); }
                groups[cat].push(req);
            });

            var html = order.map(function (cat) {
                var items = groups[cat].map(function (req) {
                    var checked = selectedReqs.indexOf(req.requirement) !== -1 ? 'checked' : '';
                    var val = req.requirement.replace(/"/g, '&quot;');
                    return '<label class="checkbox-label"><input type="checkbox" name="requirements[]" value="' + val + '" ' + checked + '> ' + req.requirement + '</label>';
                }).join('');
                return '<div class="req-group"><div class="req-group-title">' + cat + '</div><div class="checkbox-group">' + items + '</div></div>';
            }).join('');

            checklist.innerHTML = html;
            updateStatus();
        }

        function updateDisplay() {
            var val = typeSelect.value;
            if (!val) {
                typeDisplay.textContent = 'Select a scholar to view their scholarship grant.';
                typeDisplay.classList.remove('set');
            } else {
                typeDisplay.textContent = val;
                typeDisplay.classList.add('set');
            }
        }

        function renderForSelectedType() {
            var selected = typeSelect.value;
            if (!selected) {
                checklist.innerHTML = '<p style="color:#6b7280;font-size:13px;">Select a scholar to load their requirements.</p>';
                updateStatus();
                return;
            }
            var matched = allRequirements.filter(function (r) {
                return r.type_name === selected;
            });
            renderCheckboxes(matched);
        }

        function syncGrantFromScholar(resetSelections) {
            if (!scholarSelect) return;
            var opt = scholarSelect.options[scholarSelect.selectedIndex];
            var type = opt ? (opt.getAttribute('data-type') || '') : '';
            typeSelect.value = type;
            updateDisplay();
            updateParish();
            if (resetSelections) selectedReqs = [];
            renderForSelectedType();
        }

        if (scholarSelect) {
            scholarSelect.addEventListener('change', function () {
                syncGrantFromScholar(true);
            });
        }

        checklist.addEventListener('change', function (e) {
            if (e.target && e.target.type === 'checkbox') updateStatus();
        });

        var statusInput = document.getElementById('renewalStatusInput');
        var statusDisplay = document.getElementById('renewalStatusDisplay');
        if (statusInput && statusDisplay) {
            statusInput.value = 'Incomplete';
            statusDisplay.textContent = 'Incomplete';
            statusDisplay.className = 'status-display';
        }
        syncGrantFromScholar(false);
        if (parishDisplay && scholarSelect && scholarSelect.value) updateParish();
    })();
    </script>
</body>
</html>

