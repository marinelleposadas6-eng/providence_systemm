<?php
$print_program_name = 'Providence Scholarship Program';
$print_report_title = isset($print_report_title) ? trim((string)$print_report_title) : 'Report';
$print_report_meta = isset($print_report_meta) ? trim((string)$print_report_meta) : '';
$print_logo = '../' . systemLogoPath();
?>
<div class="print-header">
    <div class="print-header-brand">
        <img src="<?php echo htmlspecialchars($print_logo); ?>" alt="Providence Scholarship Program">
        <div class="print-header-text">
            <h2><?php echo htmlspecialchars($print_program_name); ?></h2>
            <h1><?php echo htmlspecialchars($print_report_title); ?></h1>
            <?php if ($print_report_meta !== ''): ?>
            <p><?php echo htmlspecialchars($print_report_meta); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
