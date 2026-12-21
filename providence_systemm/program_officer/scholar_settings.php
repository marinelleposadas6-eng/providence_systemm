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
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';
$is_finance = function_exists('isFinanceOfficer') && isFinanceOfficer();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($is_finance) {
        header("Location: scholar_settings.php?year=$selected_year");
        exit();
    }
    if (isset($_POST['save_type'])) {
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $grant_type = trim($_POST['grant_type'] ?? '');
            $grant_amount = (float)($_POST['grant_amount'] ?? 0);
            $requirements = isset($_POST['requirements']) && is_array($_POST['requirements']) ? array_filter($_POST['requirements'], 'is_string') : [];

            $req_categories = [
                'Report Card' => 'Documents',
                'Certificate of Enrollment' => 'Documents',
                'Good Moral' => 'Other',
                'Birth Cert' => 'Documents',
                'Interview' => 'Interview',
                'Recommendation Letter' => 'Documents',
                'Application Form' => 'Documents',
                'Transcript of Records' => 'Academic',
            ];

            if ($edit_id) {
                $own = $conn->query("SELECT id FROM scholar_types WHERE id = $edit_id AND brand_id = $brand_id");
                if (!$own || $own->num_rows === 0) {
                    $edit_id = 0;
                }
            }

            if ($edit_id) {
                $check = $conn->prepare("SELECT id FROM scholar_types WHERE name=? AND year=? AND id!=? AND brand_id=?");
                $check->bind_param("siii", $name, $selected_year, $edit_id, $brand_id);
                $check->execute();
                $check->store_result();
                if ($check->num_rows > 0) {
                    $error = 'Another scholarship setting with this name already exists for ' . $selected_year . '.';
                }
                $check->close();

                if (!$error) {
                    $stmt = $conn->prepare("UPDATE scholar_types SET name=?, description=?, grant_type=?, grant_amount=?, year=? WHERE id=? AND brand_id=?");
                    $stmt->bind_param("sssdiii", $name, $description, $grant_type, $grant_amount, $selected_year, $edit_id, $brand_id);
                    if (!$stmt->execute()) {
                        $error = 'Failed to update scholarship setting. Please check your input and try again.';
                    }
                }
            } else {
            $check = $conn->prepare("SELECT id FROM scholar_types WHERE name=? AND year=? AND brand_id=?");
            $check->bind_param("sii", $name, $selected_year, $brand_id);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $error = 'A scholarship setting with this name already exists for ' . $selected_year . '.';
            }
            $check->close();

            if (!$error) {
                $stmt = $conn->prepare("INSERT INTO scholar_types (brand_id, name, description, grant_type, grant_amount, year) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("isssdi", $brand_id, $name, $description, $grant_type, $grant_amount, $selected_year);
                if (!$stmt->execute()) {
                    $error = 'Failed to save scholarship setting. Please check your input and try again.';
                } else {
                    $edit_id = $conn->insert_id;
                }
            }
        }

        if (!$error && $edit_id && !empty($_POST['requirements_present'])) {
            $del = $conn->prepare("DELETE FROM scholar_type_requirements WHERE scholar_type_id = ?");
            $del->bind_param("i", $edit_id);
            $del->execute();

            foreach ($requirements as $req) {
                if (!is_string($req)) continue;
                $req = trim($req);
                if ($req === '') continue;
                $cat = $req_categories[$req] ?? 'Other';
                $ins = $conn->prepare("INSERT INTO scholar_type_requirements (scholar_type_id, requirement, category) VALUES (?, ?, ?)");
                $ins->bind_param("iss", $edit_id, $req, $cat);
                $ins->execute();
            }
        }

        if ($error) {
            header("Location: scholar_settings.php?year=$selected_year&error=" . urlencode($error));
            exit();

        }
        header("Location: scholar_settings.php?year=$selected_year&msg=saved");
        exit();

    }

    if (isset($_POST['delete_type'])) {
        $id = (int)$_POST['delete_type'];
        $stmt = $conn->prepare("DELETE FROM scholar_types WHERE id=? AND brand_id=?");
        $stmt->bind_param("ii", $id, $brand_id);
        $stmt->execute();
        header("Location: scholar_settings.php?year=$selected_year&msg=deleted");
        exit();

    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'saved') $message = 'Scholar type saved successfully!';
    if ($_GET['msg'] == 'deleted') $message = 'Scholar type deleted successfully!';
}
if (isset($_GET['error'])) {
    $error = $_GET['error'];
}

$types_result = $conn->query("SELECT * FROM scholar_types WHERE year = $selected_year AND brand_id = $brand_id ORDER BY name ASC");
$types = [];
if ($types_result) {
    while ($row = $types_result->fetch_assoc()) {
        $req_result = $conn->query("SELECT * FROM scholar_type_requirements WHERE scholar_type_id = {$row['id']} ORDER BY category, id ASC");
        $row['requirements'] = $req_result ? $req_result->fetch_all(MYSQLI_ASSOC) : [];
        $types[] = $row;
    }
}

$edit_type = null;
$edit_requirements = [];
if ($action == 'edit' && $edit_id) {
    $result = $conn->query("SELECT * FROM scholar_types WHERE id = $edit_id AND brand_id = $brand_id");
    $edit_type = $result ? $result->fetch_assoc() : null;
    if ($edit_type) {
        $req_result = $conn->query("SELECT * FROM scholar_type_requirements WHERE scholar_type_id = $edit_id ORDER BY id ASC");
        $edit_requirements = $req_result ? $req_result->fetch_all(MYSQLI_ASSOC) : [];
    }
}

$scholars_dropdown = $conn->query("SELECT id, name, scholar_type FROM scholars WHERE brand_id = $brand_id ORDER BY name ASC");
$all_scholars_list = [];
if ($scholars_dropdown) {
    while ($row = $scholars_dropdown->fetch_assoc()) {
        $all_scholars_list[] = $row;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scholar Settings | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    <style>
        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 28px;
            align-items: start;
        }
        @media (max-width: 1100px) {
            .settings-grid { grid-template-columns: 1fr; }
        }

        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #334155;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            padding: 10px 14px;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease;
        }
        .checkbox-label:hover { border-color: #cbd5e1; background: #f1f5f9; }
        .checkbox-label input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--accent);
            flex-shrink: 0;
        }
        .checkbox-label span { flex: 1; }
        .req-remove {
            margin-left: auto;
            border: none;
            background: transparent;
            color: #94a3b8;
            font-size: 18px;
            line-height: 1;
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 6px;
            flex-shrink: 0;
        }
        .req-remove:hover { color: #ef4444; background: #fee2e2; }
        .req-add-row {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }
        .req-add-row input {
            flex: 1;
            padding: 9px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 13px;
            color: #0f172a;
            background: #ffffff;
        }

        .type-card {
            background: #ffffff;
            border: 1px solid #f1f5f9;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04), 0 4px 12px rgba(0,0,0,0.03);
            transition: all 0.2s ease;
            margin-bottom: 14px;
        }
        .type-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.06), 0 8px 24px rgba(0,0,0,0.04);
            border-color: #e2e8f0;
        }
        .card-actions {
            display: flex;
            gap: 6px;
            flex-wrap: nowrap;
        }
        .category-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 16px;
            margin-bottom: 0;
        }
        .category-row:hover {
            border-color: #e2e8f0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05), 0 6px 20px rgba(0,0,0,0.03);
        }
        .category-row .category-heading { margin-bottom: 0; }
        .category-row .card-actions { flex-shrink: 0; }
        .category-heading {
            margin-bottom: 0;
        }
        .category-heading a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #ffffff;
            background: var(--accent);
            border: none;
            border-radius: 8px;
            text-decoration: none;
            box-shadow: 0 2px 6px rgba(0, 166, 15, 0.3);
            transition: var(--transition);
        }
        .category-heading a:hover {
            background: var(--accent-dark);
            box-shadow: 0 4px 12px rgba(0, 166, 15, 0.35);
            transform: translateY(-1px);
            color: #ffffff;
        }

        .type-detail-card {
            display: flex;
            flex-direction: column;
            margin-bottom: 14px;
        }
        .type-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 16px 18px;
            border-bottom: 1px solid #f1f5f9;
        }
        .type-card-meta {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            padding: 14px 18px;
        }
        .type-card-meta .meta-item {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .meta-item .meta-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #94a3b8;
        }
        .meta-item .meta-value {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }
        .type-card-reqs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding: 0 18px 16px;
        }
        .type-card-note {
            margin: 0 18px 14px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
            color: #92400e;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 8px;
        }
        .req-chip {
            display: inline-block;
            padding: 4px 10px;
            font-size: 11.5px;
            font-weight: 600;
            color: #166534;
            background: #ecfdf3;
            border: 1px solid #bbf7d0;
            border-radius: 999px;
        }
        .req-chip-empty {
            font-size: 12px;
            color: #94a3b8;
            font-style: italic;
        }

        .settings-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .settings-list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 14px;
        }
        .settings-list-header h2 {
            margin: 0;
            font-size: 18px;
            color: #0f172a;
            font-weight: 700;
        }

        .settings-panel {
            background: #ffffff;
            border: 1px solid #f1f5f9;
            border-radius: 16px;
            padding: 32px 36px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04), 0 4px 12px rgba(0,0,0,0.03);
            position: sticky;
            top: 80px;
        }
        .settings-panel h2 {
            margin: 0 0 20px;
            font-size: 17px;
            color: #0f172a;
            font-weight: 700;
            letter-spacing: -0.3px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f1f5f9;
        }
        .settings-panel .form-group label {
            color: #334155;
            font-weight: 600;
        }
        .settings-panel .form-actions {
            display: flex;
            justify-content: flex-start;
            gap: 10px;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #f1f5f9;
        }
        .grant-amount-input {
            width: 150px !important;
        }

        .empty-state {
            text-align: center;
            padding: 48px 24px;
            color: #94a3b8;
            font-size: 14px;
        }
    </style>
    </head>
<body>
    <?php $page_title = 'Scholar Settings'; ?>
    <?php include __DIR__ . '/../partials/top_header.php'; ?>
    <div class="dashboard-layout">
                <?php include __DIR__ . '/../partials/sidebar_program_officer.php'; ?>

        <main class="main-content">

            <div class="content-area">
                <?php if ($message): ?>
                    <div class="alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="settings-list-header" style="margin-bottom:20px;justify-content:space-between;align-items:center;display:flex;">
                    <h2>Scholarship Settings</h2>
                    <?php if (!$is_finance): ?>
                    <a href="scholar_settings.php?year=<?php echo $selected_year; ?>&action=add" class="btn btn-primary">+ Add Scholarship</a>
                    <?php endif; ?>
                </div>

                <div class="settings-grid">
                    <div class="settings-list">
                        <?php if (empty($types)): ?>
                            <p class="empty-state">No scholarship settings defined yet for <?php echo $selected_year; ?>.</p>
                        <?php else: ?>
                            <?php foreach ($types as $type): ?>
                                <?php $type_requirements = getScholarTypeRequirements($conn, $type['name'], $selected_year); ?>
                                <div class="type-card">
                                    <div class="type-card-top">
                                        <div class="category-heading"><a href="scholars.php?year=<?php echo $selected_year; ?>&amp;scholar_type=<?php echo urlencode($type['name']); ?>"><?php echo htmlspecialchars($type['name']); ?></a></div>
                                        <?php if (!$is_finance): ?>
                                        <div class="card-actions">
                                            <a href="scholar_settings.php?action=edit&id=<?php echo $type['id']; ?>&year=<?php echo $selected_year; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this scholarship setting?');">
                                                <button type="submit" name="delete_type" value="<?php echo $type['id']; ?>" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="type-card-meta">
                                        <div class="meta-item">
                                            <span class="meta-label">Sailing Amount (per semester)</span>
                                            <span class="meta-value"><?php echo $type['grant_amount'] !== null && $type['grant_amount'] !== '' ? '&#8369;' . number_format((float)$type['grant_amount'], 2) : '-'; ?></span>
                                        </div>
                                        <div class="meta-item">
                                            <span class="meta-label">Requirements</span>
                                            <span class="meta-value"><?php echo count($type_requirements); ?> item<?php echo count($type_requirements) === 1 ? '' : 's'; ?></span>
                                        </div>
                                    </div>
                                    <?php if (stripos($type['name'], 'Providence') !== false): ?>
                                        <div class="type-card-note">For public school students only.</div>
                                    <?php endif; ?>
                                    <div class="type-card-reqs">
                                        <?php if (empty($type_requirements)): ?>
                                            <span class="req-chip-empty">No requirements configured yet.</span>
                                        <?php else: ?>
                                            <?php foreach ($type_requirements as $type_req): ?>
                                                <span class="req-chip"><?php echo htmlspecialchars($type_req['requirement']); ?></span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php if (!$is_finance): ?>
                    <div class="settings-panel">
                        <h2><?php echo $edit_type ? 'Edit Scholar Type' : 'New Scholar Type'; ?></h2>
                        <form method="POST" action="scholar_settings.php?year=<?php echo $selected_year; ?><?php echo $edit_type ? '&action=edit&id='.$edit_type['id'] : ''; ?>">
                            <div class="form-grid">
                                <div class="form-group full-width">
                                    <label>Type Name *</label>
                                    <input type="text" name="name" required placeholder="e.g. AY Foundation Scholar" value="<?php echo $edit_type ? htmlspecialchars($edit_type['name']) : ''; ?>">
                                </div>
                                <div class="form-group full-width">
                                    <label>Description</label>
                                    <textarea name="description" placeholder="Describe this scholar type..."><?php echo $edit_type ? htmlspecialchars($edit_type['description']) : ''; ?></textarea>
                                </div>
                                <div class="form-group full-width">
                                    <label>Sailing Amount (per semester) *</label>
                                    <input type="number" name="grant_amount" step="0.01" min="0" required placeholder="e.g. 18500.00" value="<?php echo $edit_type ? $edit_type['grant_amount'] : ''; ?>">
                                    <small style="color:#6b7280;font-size:12px;">This amount is available for each semester. For example, &#8369;18,500 for 1st Semester and &#8369;18,500 again for 2nd Semester.</small>
                                </div>
                                <div class="form-group full-width">
                                    <input type="hidden" name="requirements_present" value="1">
                                    <label>Requirements</label>
                                    <div class="checkbox-group" id="requirementsGroup">
                                        <?php if (empty($edit_requirements)): ?>
                                            <span class="req-chip-empty">No requirements configured yet.</span>
                                        <?php else: ?>
                                            <?php foreach ($edit_requirements as $req): ?>
                                                <label class="checkbox-label">
                                                    <input type="checkbox" name="requirements[]" value="<?php echo htmlspecialchars($req['requirement'], ENT_QUOTES, 'UTF-8'); ?>" checked>
                                                    <span><?php echo htmlspecialchars($req['requirement'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                    <button type="button" class="req-remove" title="Remove requirement" onclick="removeRequirement(this)">&times;</button>
                                                </label>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="req-add-row">
                                        <input type="text" id="newRequirementInput" placeholder="Add a requirement (e.g. Birth Cert)">
                                        <button type="button" class="btn btn-secondary" onclick="addRequirement()">Add</button>
                                    </div>
                                </div>
                            </div>


                            <div class="form-actions">
                                <button type="submit" name="save_type" class="btn btn-success"><?php echo $edit_type ? 'Update' : 'Save'; ?></button>
                                <?php if ($edit_type): ?>
                                    <a href="scholar_settings.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <script>
        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        function addRequirement() {
            const input = document.getElementById('newRequirementInput');
            if (!input) return;
            const value = input.value.trim();
            if (!value) return;
            const group = document.getElementById('requirementsGroup');
            const empty = group.querySelector('.req-chip-empty');
            if (empty) empty.parentNode.removeChild(empty);
            const existing = group.querySelectorAll('input[type="checkbox"]');

            for (const cb of existing) {
                if (cb.value.toLowerCase() === value.toLowerCase()) {
                    input.value = '';
                    cb.checked = true;
                    return;
                }
            }
            const label = document.createElement('label');
            label.className = 'checkbox-label';
            label.innerHTML = '<input type="checkbox" name="requirements[]" value="' + escapeHtml(value) + '" checked><span>' + escapeHtml(value) + '</span><button type="button" class="req-remove" title="Remove requirement" onclick="removeRequirement(this)">&times;</button>';
            group.appendChild(label);
            input.value = '';
            input.focus();
        }

        function removeRequirement(btn) {
            const label = btn.closest('.checkbox-label');
            if (label) label.parentNode.removeChild(label);
        }

        const reqInput = document.getElementById('newRequirementInput');
        if (reqInput) {
            reqInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addRequirement();
                }
            });
        }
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

