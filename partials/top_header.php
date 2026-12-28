<?php
$th_dir = basename(dirname($_SERVER['PHP_SELF']));
$th_prefix = ($th_dir === 'parish' || $th_dir === 'program_officer') ? '../' : '';
$th_logo = $th_prefix . systemLogoPath();
$th_title = isset($page_title) ? $page_title : '';
$th_year = isset($selected_year) ? (int)$selected_year : (int)date('Y');
$th_years = (isset($year_range) && is_array($year_range)) ? $year_range : getAcademicYearRange();
$th_script = basename($_SERVER['PHP_SELF']);
$th_show_year = isset($show_year_selector) ? (bool)$show_year_selector : true;
// Brand link: from /auth/ (2FA pages) go back into the user's own dashboard.
$th_brand = 'dashboard.php';
if ($th_dir === 'auth') {
    $th_brand = (($_SESSION['user_type'] ?? '') === 'parish') ? '../parish/dashboard.php' : '../program_officer/dashboard.php';
}
?>
<header class="top-header">
    <div class="top-header-left">
        <button class="sidebar-toggle" type="button" aria-label="Toggle sidebar" onclick="toggleSidebar()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
        <a class="top-header-brand" href="<?php echo $th_brand; ?>?year=<?php echo $th_year; ?>">
            <img class="brand-logo" src="<?php echo htmlspecialchars($th_logo); ?>" alt="<?php echo htmlspecialchars(systemLogoAlt()); ?>">
            <span class="brand-text">
                <span class="brand-name"><?php echo htmlspecialchars(systemName()); ?></span>
                <span class="brand-tagline"><?php echo htmlspecialchars(systemTagline()); ?></span>
            </span>
        </a>
        <?php if ($th_title !== ''): ?>
        <h1 class="page-title"><?php echo htmlspecialchars($th_title); ?></h1>
        <?php endif; ?>
    </div>
    <div class="top-header-right">
        <?php if ($th_show_year): ?>
        <div class="year-selector">
            <label for="yearSelect">Academic Year:</label>
            <select id="yearSelect" onchange="window.location.href='<?php echo $th_script; ?>?year='+this.value">
                <?php foreach ($th_years as $y): ?>
                <option value="<?php echo $y; ?>" <?php echo $y == $th_year ? 'selected' : ''; ?>><?php echo $y . '-' . ($y + 1); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
    </div>
</header>
