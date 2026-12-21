<?php
require '../config/session.php';
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'program_officer') {
    header("Location: ../auth/login_program_officer.php");
    exit();

}

require '../config/db.php';

$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$year_range = getAcademicYearRange();
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';
$error = '';
$brand_id = getCurrentBrandId();
$is_finance = function_exists('isFinanceOfficer') && isFinanceOfficer();
if ($is_finance) { $action = 'list'; }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($is_finance) {
        header("Location: parishes.php?year=$selected_year");
        exit();
    }
    if (isset($_POST['add_parish'])) {
        $name = trim($_POST['name']);
        $address = trim($_POST['address'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $coordinator = trim($_POST['coordinator'] ?? '');

        $stmt = $conn->prepare("INSERT INTO parishes (name, address, contact, coordinator) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $address, $contact, $coordinator);
        if ($stmt->execute()) {
            header("Location: parishes.php?year=$selected_year&msg=added");
            exit();

        } else {
            $error = "Failed to add parish. Please check your input and try again.";
        }
    }

    if (isset($_POST['edit_parish'])) {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);
        $address = trim($_POST['address'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $coordinator = trim($_POST['coordinator'] ?? '');

        $stmt = $conn->prepare("UPDATE parishes SET name=?, address=?, contact=?, coordinator=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $address, $contact, $coordinator, $id);
        if ($stmt->execute()) {
            header("Location: parishes.php?year=$selected_year&msg=updated");
            exit();

        } else {
            $error = "Failed to update parish. Please check your input and try again.";
        }
    }

    if (isset($_POST['delete_parish'])) {
        $id = (int)$_POST['delete_parish'];
        $stmt = $conn->prepare("DELETE FROM parishes WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        header("Location: parishes.php?year=$selected_year&msg=deleted");
        exit();

    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'added') $message = 'Parish added successfully!';
    if ($_GET['msg'] == 'updated') $message = 'Parish updated successfully!';
    if ($_GET['msg'] == 'deleted') $message = 'Parish deleted successfully!';
}

$brand_filter = ($brand_id > 0 ? " AND s.brand_id = $brand_id" : "") . " AND s.status != 'Graduated'";
$parishes = $conn->query("(SELECT p.id, p.name, p.address, p.contact, p.coordinator, p.created_at, (SELECT COUNT(*) FROM scholars s WHERE s.parish = p.name AND s.year = $selected_year$brand_filter) as scholar_count FROM parishes p) UNION (SELECT NULL as id, pu.parish_name as name, NULL as address, NULL as contact, NULL as coordinator, NULL as created_at, (SELECT COUNT(*) FROM scholars s WHERE s.parish = pu.parish_name AND s.year = $selected_year$brand_filter) as scholar_count FROM parish_users pu WHERE pu.parish_name NOT IN (SELECT name FROM parishes) GROUP BY pu.parish_name) ORDER BY name ASC");
$parish_count = $parishes ? $parishes->num_rows : 0;

$edit_parish = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $result = $conn->query("SELECT * FROM parishes WHERE id = $id");
    $edit_parish = $result ? $result->fetch_assoc() : null;
}

// Pre-fill for "Add Parish" launched from the unassigned-parish list.
$prefill_name = '';
if (isset($_GET['name']) && is_string($_GET['name'])) {
    $prefill_name = trim($_GET['name']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parish Management | <?php echo htmlspecialchars(systemFullName()); ?></title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo systemThemeCss(); ?>
    </head>
<body>
    <?php $page_title = 'Parish Management'; ?>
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

                <?php $show_form = ($action == 'add' || ($action == 'edit' && $edit_parish)); ?>
                <?php if (!$show_form): ?>
                <div class="table-container">
                    <div class="table-header">
                        <h2>Parishes (<?php echo $parish_count; ?>)</h2>
                        <?php if (!$is_finance): ?>
                        <a href="parishes.php?action=add&year=<?php echo $selected_year; ?>" class="btn btn-primary">+ Add Parish</a>
                        <?php endif; ?>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Parish Name</th>
                                <th>Coordinator</th>
                                <th>Address</th>
                                <th>Contact</th>
                                <th class="num-col">Scholars (<?php echo $selected_year; ?>)</th>
                                <th class="actions-col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($parishes && $parishes->num_rows > 0): ?>
                                <?php while ($row = $parishes->fetch_assoc()): ?>
                                    <?php
                                        $p_id = $row['id'];
                                        $p_name = (string)$row['name'];
                                        $p_addr = trim((string)($row['address'] ?? ''));
                                        $p_contact = trim((string)($row['contact'] ?? ''));
                                        $p_coord = trim((string)($row['coordinator'] ?? ''));
                                        $p_count = (int)$row['scholar_count'];
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($p_name); ?></strong>
                                            <?php if ($p_id === null): ?>
                                                <span class="status-badge status-cancelled" style="margin-left:8px;">Not in directory</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $p_coord !== '' ? htmlspecialchars($p_coord) : '<span class="cell-muted">&mdash;</span>'; ?></td>
                                        <td><?php echo $p_addr !== '' ? htmlspecialchars($p_addr) : '<span class="cell-muted">&mdash;</span>'; ?></td>
                                        <td><?php echo $p_contact !== '' ? htmlspecialchars($p_contact) : '<span class="cell-muted">&mdash;</span>'; ?></td>
                                        <td class="num-col"><span class="count-pill<?php echo $p_count === 0 ? ' count-pill-zero' : ''; ?>"><?php echo $p_count; ?></span></td>
                                        <td class="actions">
                                            <div class="actions-menu">
                                                <button type="button" class="actions-toggle" aria-haspopup="true" aria-expanded="false" aria-label="Actions" onclick="toggleActionsMenu(this, event)"><i class="fa fa-ellipsis-vertical"></i></button>
                                                <div class="actions-dropdown">
                                                    <a href="scholars.php?year=<?php echo $selected_year; ?>&parish=<?php echo urlencode($p_name); ?>" class="actions-item"><i class="fa fa-users"></i> View Scholars</a>
                                                    <?php if ($p_id !== null): ?>
                                                        <?php if (!$is_finance): ?>
                                                        <a href="parishes.php?action=edit&id=<?php echo (int)$p_id; ?>&year=<?php echo $selected_year; ?>" class="actions-item"><i class="fa fa-pen"></i> Edit</a>
                                                        <form method="POST" onsubmit="return confirm('Delete this parish?');">
                                                            <input type="hidden" name="delete_parish" value="<?php echo (int)$p_id; ?>">
                                                            <button type="submit" class="actions-item actions-item-danger"><i class="fa fa-trash"></i> Delete</button>
                                                        </form>
                                                        <?php endif; ?>
                                                    <?php elseif (!$is_finance): ?>
                                                        <a href="parishes.php?action=add&year=<?php echo $selected_year; ?>&name=<?php echo urlencode($p_name); ?>" class="actions-item"><i class="fa fa-plus"></i> Add to directory</a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="empty-state"><p>No parishes found</p></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <?php if ($show_form): ?>
                    <div class="form-container">
                        <h2><?php echo $edit_parish ? 'Edit Parish' : 'Add New Parish'; ?></h2>
                        <form method="POST" action="parishes.php?year=<?php echo $selected_year; ?>">
                            <?php if ($edit_parish): ?>
                                <input type="hidden" name="id" value="<?php echo $edit_parish['id']; ?>">
                            <?php endif; ?>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Parish Name *</label>
                                    <input type="text" name="name" required value="<?php echo $edit_parish ? htmlspecialchars($edit_parish['name'] ?? '') : htmlspecialchars($prefill_name); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Address</label>
                                    <input type="text" name="address" value="<?php echo $edit_parish ? htmlspecialchars($edit_parish['address'] ?? '') : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Contact</label>
                                    <input type="text" name="contact" value="<?php echo $edit_parish ? htmlspecialchars($edit_parish['contact'] ?? '') : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Coordinator</label>
                                    <input type="text" name="coordinator" placeholder="e.g. Juan Dela Cruz" value="<?php echo $edit_parish ? htmlspecialchars($edit_parish['coordinator'] ?? '') : ''; ?>">
                                </div>


                            </div>
                            <div class="form-actions">
                                <button type="submit" name="<?php echo $edit_parish ? 'edit_parish' : 'add_parish'; ?>" class="btn btn-success"><?php echo $edit_parish ? 'Update Parish' : 'Add Parish'; ?></button>
                                <a href="parishes.php?year=<?php echo $selected_year; ?>" class="btn btn-secondary">Cancel</a>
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
</body>
</html>

