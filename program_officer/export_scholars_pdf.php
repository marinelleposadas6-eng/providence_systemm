<?php
require '../config/session.php';
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'program_officer') {
    header("Location: ../auth/login_program_officer.php");
    exit();
}

require '../config/db.php';
require '../config/scholars_functions.php';
require '../config/export_functions.php';
require '../config/pdf_functions.php';
require_once __DIR__ . '/../app/2fa/bootstrap.php';
tfa_require_export();

$brand_id = getCurrentBrandId();
$default_school_year = (date('n') >= 7 ? date('Y') : date('Y') - 1);
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : $default_school_year;

$tuition_status = [];
$t_stmt = $conn->prepare("SELECT scholar_id, payment_status FROM tuitions WHERE year = ? AND brand_id = ?");
if ($t_stmt) {
    $t_stmt->bind_param("ii", $selected_year, $brand_id);
    $t_stmt->execute();
    $tuition_check = $t_stmt->get_result();
    if ($tuition_check) {
        while ($t = $tuition_check->fetch_assoc()) {
            if (!isset($tuition_status[$t['scholar_id']])) {
                $tuition_status[$t['scholar_id']] = $t['payment_status'];
            } elseif ($tuition_status[$t['scholar_id']] == 'Unpaid') {
                $tuition_status[$t['scholar_id']] = $t['payment_status'];
            }
        }
    }
}

$export_q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$export_parish = isset($_GET['parish']) ? trim((string)$_GET['parish']) : '';
$export_type = isset($_GET['scholar_type']) ? trim((string)$_GET['scholar_type']) : '';
$export_status = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$export_semester = isset($_GET['semester']) ? trim((string)$_GET['semester']) : '';
$export_scholars = null;
if ($export_q !== '' || $export_parish !== '' || $export_type !== '' || $export_status !== '' || $export_semester !== '') {
    $e_conditions = ["brand_id = ?", "year = ?"];
    $e_params = [$brand_id, $selected_year];
    $e_types = "ii";
    if ($export_parish !== '') { $e_conditions[] = "parish = ?"; $e_params[] = $export_parish; $e_types .= "s"; }
    if ($export_type !== '') { $e_conditions[] = "scholar_type = ?"; $e_params[] = $export_type; $e_types .= "s"; }
    if ($export_status !== '') { $e_conditions[] = "status = ?"; $e_params[] = $export_status; $e_types .= "s"; }
    if ($export_semester !== '') { $e_conditions[] = "semester = ?"; $e_params[] = $export_semester; $e_types .= "s"; }
    if ($export_q !== '') {
        $e_conditions[] = "(name LIKE ? OR parish LIKE ? OR school LIKE ? OR program LIKE ?)";
        $e_like = '%' . $export_q . '%';
        array_push($e_params, $e_like, $e_like, $e_like, $e_like);
        $e_types .= "ssss";
    }
    $e_stmt = $conn->prepare("SELECT * FROM scholars WHERE " . implode(" AND ", $e_conditions) . " ORDER BY name ASC");
    if ($e_stmt) {
        $e_stmt->bind_param($e_types, ...$e_params);
        $e_stmt->execute();
        $export_scholars = $e_stmt->get_result();
    }
} else {
    $export_scholars = getAllScholarsByYear($conn, $selected_year, $brand_id);
}

$filters = [];
if ($export_parish !== '') $filters[] = 'Parish: ' . $export_parish;
if ($export_type !== '') $filters[] = 'Scholar Type: ' . $export_type;
if ($export_status !== '') $filters[] = 'Status: ' . $export_status;
if ($export_semester !== '') $filters[] = 'Semester: ' . $export_semester;
if ($export_q !== '') $filters[] = 'Search: ' . $export_q;
if ($export_status === '') $filters[] = 'Scope: Active scholars (Graduated excluded)';

$meta = 'Generated: ' . date('M d, Y h:i A');
if (function_exists('currentUserDisplayName')) {
    $generated_by = trim((string)currentUserDisplayName());
    if ($generated_by !== '') $meta .= ' by ' . $generated_by;
}
$meta .= '  |  Filters: ' . implode('  |  ', $filters);

$column_defs = [
    ['label' => '#', 'width' => 45, 'align' => 'center'],
    ['label' => 'Name', 'width' => 190, 'align' => 'left'],
    ['label' => 'Age', 'width' => 50, 'align' => 'center'],
    ['label' => 'Gender', 'width' => 70, 'align' => 'center'],
    ['label' => 'Contact', 'width' => 115, 'align' => 'left'],
    ['label' => 'Address', 'width' => 190, 'align' => 'left'],
    ['label' => 'School', 'width' => 170, 'align' => 'left'],
    ['label' => 'Program', 'width' => 150, 'align' => 'left'],
    ['label' => 'Year Level', 'width' => 90, 'align' => 'center'],
    ['label' => 'Semester', 'width' => 95, 'align' => 'center'],
    ['label' => 'Scholar Type', 'width' => 135, 'align' => 'left'],
    ['label' => 'Sailing Amount / Semester (₱)', 'width' => 160, 'align' => 'right'],
    ['label' => 'Parish', 'width' => 175, 'align' => 'left'],
    ['label' => 'Tuition Status', 'width' => 105, 'align' => 'center'],
    ['label' => 'GPA', 'width' => 60, 'align' => 'center'],
    ['label' => 'Birthday', 'width' => 105, 'align' => 'center'],
    ['label' => 'Guardian', 'width' => 160, 'align' => 'left'],
    ['label' => 'Email', 'width' => 180, 'align' => 'left'],
    ['label' => 'Remarks', 'width' => 220, 'align' => 'left'],
];

$status_styles = [
    'status-complete' => [[220, 252, 231], [22, 101, 52]],
    'status-paid' => [[220, 252, 231], [22, 101, 52]],
    'status-active' => [[220, 252, 231], [22, 101, 52]],
    'status-incomplete' => [[254, 243, 199], [146, 64, 14]],
    'status-partial' => [[254, 243, 199], [146, 64, 14]],
    'status-pending' => [[254, 243, 199], [146, 64, 14]],
    'status-unpaid' => [[254, 226, 226], [153, 27, 27]],
    'status-dropped' => [[254, 226, 226], [153, 27, 27]],
    'status-inactive' => [[254, 226, 226], [153, 27, 27]],
    'status-new' => [[254, 226, 226], [153, 27, 27]],
    'status-graduated' => [[224, 231, 255], [55, 48, 163]],
];

$pdf = new ScholarPdfExport('L', 'pt', 'A4');
$pdf->SetMargins(20, 14, 26);
$pdf->SetAutoPageBreak(false);
$pdf->SetTitle('List of Scholars - School Year ' . format_school_year($selected_year));
$pdf->theme_color = ScholarPdfExport::colorFromHex(systemThemeColor());
$pdf->report_title = 'List of Scholars';
$pdf->report_subtitle = 'School Year ' . format_school_year($selected_year);
$pdf->report_meta = $meta;

$total_width = 0;
foreach ($column_defs as $col) {
    $total_width += $col['width'];
}
$scale = ($pdf->GetPageWidth() - 40) / $total_width;
$pdf->table_x = 20;
$pdf->table_width = $pdf->GetPageWidth() - 40;
$pdf->body_bottom = $pdf->GetPageHeight() - 32;
foreach ($column_defs as $col) {
    $pdf->columns[] = [
        'label' => $col['label'],
        'width' => $col['width'] * $scale,
        'align' => $col['align'],
    ];
}

$pdf->AddPage();

$count = 0;
if ($export_scholars) {
    while ($row = $export_scholars->fetch_assoc()) {
        if ($export_status !== 'Graduated' && ($row['status'] ?? '') === 'Graduated') continue;
        $count++;
        $scholar_type = getScholarType($row);
        $allowed_amount = getScholarGrantAmount($conn, $scholar_type, $selected_year, $brand_id);
        $t_status = $tuition_status[$row['id']] ?? 'N/A';
        $text = function ($value) {
            $value = str_replace(["\r", "\n"], ' ', (string)($value ?? ''));
            return trim($value) !== '' ? $value : '-';
        };
        $birthday = trim((string)($row['birthday'] ?? ''));
        if ($birthday !== '' && strtotime($birthday) !== false) {
            $birthday = date('M d, Y', strtotime($birthday));
        }

        $cells = [
            ['text' => (string)$count],
            ['text' => $text($row['name']), 'bold' => true, 'color' => [15, 23, 42]],
            ['text' => (string)(int)($row['age'] ?? 0)],
            ['text' => $text($row['gender'] ?? '')],
            ['text' => $text($row['contact'] ?? '')],
            ['text' => $text($row['address'] ?? '')],
            ['text' => $text($row['school'] ?? '')],
            ['text' => $text($row['program'] ?? '')],
            ['text' => $text($row['year_level'] ?? '')],
            ['text' => $text($row['semester'] ?? '')],
            ['text' => ($scholar_type ?: '-')],
            ['text' => $allowed_amount !== null ? 'PHP ' . number_format((float)$allowed_amount, 2, '.', '') : '-'],
            ['text' => $text($row['parish'] ?? '')],
            ['text' => $t_status],
            ['text' => trim((string)($row['gpa'] ?? '')) !== '' ? number_format((float)$row['gpa'], 2, '.', '') : '-'],
            ['text' => $birthday !== '' ? $birthday : '-'],
            ['text' => $text($row['guardian_name'] ?? '')],
            ['text' => $text($row['email'] ?? '')],
            ['text' => $text($row['remarks'] ?? '')],
        ];

        $style_key = excelStatusClass($t_status);
        if (isset($status_styles[$style_key])) {
            $cells[13]['fill'] = $status_styles[$style_key][0];
            $cells[13]['color'] = $status_styles[$style_key][1];
            $cells[13]['bold'] = true;
        }

        $pdf->drawRow($cells, $count % 2 === 0);
    }
}

if ($count === 0) {
    $pdf->SetFont('Helvetica', '', 9);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->SetXY($pdf->table_x, $pdf->GetY() + 10);
    $pdf->Cell($pdf->table_width, 14, pdf_text('No scholars found for the selected filters.'), 0, 0, 'C');
}

$pdf->finishTable();
$pdf->footer_label = 'Total scholars: ' . $count . '  |  School Year ' . format_school_year($selected_year);
$pdf->Output('D', 'Masterlist_of_Scholars_' . $selected_year . '.pdf');
exit();
