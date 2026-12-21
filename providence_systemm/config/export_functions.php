<?php

function excelPaperDefinition($paper = null) {
    $papers = [
        'a4' => ['css' => 'A4', 'index' => 9],
        'letter' => ['css' => 'Letter', 'index' => 1],
        'legal' => ['css' => 'Legal', 'index' => 5],
    ];
    $aliases = [
        'short' => 'letter',
        'short bond' => 'letter',
        'long' => 'legal',
        'long bond' => 'legal',
        'folio' => 'legal',
    ];
    $key = is_scalar($paper) ? strtolower(trim((string)$paper)) : '';
    $key = $aliases[$key] ?? $key;
    return $papers[$key] ?? $papers['a4'];
}

function excelExportStart($filename, $title, $columns, $options = []) {
    $sheet = $options['sheet'] ?? 'Report';
    $subtitle = $options['subtitle'] ?? '';
    $filters = $options['filters'] ?? [];
    $brand = $options['brand'] ?? 'Providence Scholarship Program';
    $landscape = !empty($options['landscape']);
    $paper = excelPaperDefinition($options['paper'] ?? ($_GET['paper'] ?? 'a4'));
    $orientation = $landscape ? 'Landscape' : 'Portrait';
    $orientation_css = $landscape ? 'landscape' : 'portrait';
    $col_count = max(1, count($columns));
    $GLOBALS['excel_export_col_count'] = $col_count;

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    $safe_filename = preg_replace('/[^A-Za-z0-9_.-]/', '_', (string)$filename);
    $safe_filename = trim($safe_filename, '._') ?: 'Report.xls';
    header('Content-Disposition: attachment; filename="' . $safe_filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Cache-Control: max-age=0, no-cache, no-store, must-revalidate');

    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
    echo '<head>';
    echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
    echo '<meta name="ProgId" content="Excel.Sheet">';
    echo '<meta name="Generator" content="Providence Scholarship System">';
    echo '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>';
    $safe_sheet = str_replace(['\\', '/', '*', '?', ':', '[', ']'], '_', (string)$sheet);
    $safe_sheet = trim(substr($safe_sheet, 0, 31));
    if ($safe_sheet === '') $safe_sheet = 'Report';
    echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>' . htmlspecialchars($safe_sheet, ENT_QUOTES, 'UTF-8') . '</x:Name><x:WorksheetOptions><x:DisplayGridlines/><x:Selected/><x:FreezePanes/><x:FrozenNoSplit/><x:SplitHorizontal>6</x:SplitHorizontal><x:TopRowBottomPane>7</x:TopRowBottomPane><x:ActivePane>2</x:ActivePane><x:PageSetup><Layout x:Orientation="' . $orientation . '"/><PageMargins x:Bottom="0.3" x:Left="0.3" x:Right="0.3" x:Top="0.3"/></x:PageSetup><x:FitToPage/><x:Print><x:ValidPrinterInfo/><x:PaperSizeIndex>' . (int)$paper['index'] . '</x:PaperSizeIndex><x:FitWidth>1</x:FitWidth><x:FitHeight>1</x:FitHeight><x:HorizontalResolution>600</x:HorizontalResolution><x:VerticalResolution>600</x:VerticalResolution></x:Print><x:ProtectObjects>False</x:ProtectObjects><x:ProtectScenarios>False</x:ProtectScenarios></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
    echo '<style>';
    echo '@page{size:' . $paper['css'] . ' ' . $orientation_css . ';margin:0.3in;mso-page-orientation:' . $orientation_css . ';}';
    echo 'html,body{margin:0;padding:0;}';
    echo 'body{font-family:Calibri,Arial,sans-serif;color:#1f2937;}';
    echo 'table{border-collapse:collapse;table-layout:fixed;width:100%;}';
    echo 'td,th{padding:4px 6px;font-size:10px;vertical-align:middle;border-right:1px solid #e2e8f0;overflow-wrap:break-word;word-break:break-word;}';
    echo 'td:last-child,th:last-child{border-right:1px solid #94a3b8;}';
    echo '.title-row td{font-size:16px;font-weight:bold;text-align:center;border:none;padding-top:10px;color:#064e3b;}';
    echo '.subtitle-row td{font-size:12px;font-weight:bold;text-align:center;border:none;color:#334155;}';
    echo '.meta-row td{font-size:10px;text-align:center;border:none;color:#64748b;padding-bottom:10px;}';
    echo '.spacer-row td{border:none;height:8px;}';
    echo '.header-row th{background:#064e3b;color:#ffffff;font-weight:bold;font-size:10px;text-align:center;border:1px solid #064e3b;}';
    echo 'tbody td{border:1px solid #cbd5e1;}';
    echo 'tr.row-alt td{background:#f1f5f9;}';
    echo '.text-left{text-align:left;}';
    echo '.text-center{text-align:center;}';
    echo '.text-right{text-align:right;}';
    echo '.cell-name{font-weight:bold;color:#0f172a;}';
    echo '.cell-wrap{white-space:normal;}';
    echo '.cell-text{mso-number-format:"\@";}';
    echo '.cell-number{mso-number-format:"#,##0.00";text-align:right;}';
    echo '.cell-currency{mso-number-format:"\0022₱\0022#,##0.00";text-align:right;}';
    echo '.cell-integer{mso-number-format:"0";text-align:center;}';
    echo '.cell-date{mso-number-format:"mmm d, yyyy";text-align:center;}';
    echo '.cell-datetime{mso-number-format:"mmm d, yyyy h:mm AM/PM";text-align:center;}';
    echo '.cell-time{mso-number-format:"h:mm AM/PM";text-align:center;}';
    echo '.status-complete,.status-paid,.status-active{background:#dcfce7 !important;color:#166534;font-weight:bold;}';
    echo '.status-incomplete,.status-partial,.status-pending{background:#fef3c7 !important;color:#92400e;font-weight:bold;}';
    echo '.status-unpaid,.status-dropped,.status-inactive,.status-new{background:#fee2e2 !important;color:#991b1b;font-weight:bold;}';
    echo '.status-graduated{background:#e0e7ff !important;color:#3730a3;font-weight:bold;}';
    echo '.footer-row td{border:none;font-size:10px;color:#64748b;padding-top:10px;}';
    echo '.total-row td{border:1px solid #94a3b8;background:#e2e8f0;font-weight:bold;}';
    echo '.group-row td{border:1px solid #94a3b8;background:#e2e8f0;color:#064e3b;font-weight:bold;text-align:left;}';
    echo '</style>';
    echo '</head><body>';
    echo '<table border="0" cellpadding="0" cellspacing="0">';
    echo '<colgroup>';
    $widths = [];
    foreach ($columns as $col) {
        $widths[] = max(1, (int)(is_array($col) ? ($col['width'] ?? 120) : 120));
    }
    $total_width = array_sum($widths) ?: 1;
    foreach ($widths as $width) {
        echo '<col style="width:' . round($width / $total_width * 100, 3) . '%">';
    }
    echo '</colgroup>';
    echo '<tr class="title-row"><td colspan="' . $col_count . '">' . htmlspecialchars($brand, ENT_QUOTES, 'UTF-8') . '</td></tr>';
    echo '<tr class="subtitle-row"><td colspan="' . $col_count . '">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</td></tr>';
    if ($subtitle !== '') {
        echo '<tr class="meta-row"><td colspan="' . $col_count . '">' . htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') . '</td></tr>';
    }
    $meta = 'Generated: ' . date('M d, Y h:i A');
    if (function_exists('currentUserDisplayName')) {
        $generated_by = trim((string)currentUserDisplayName());
        if ($generated_by !== '') $meta .= ' by ' . $generated_by;
    }
    $filter_parts = [];
    foreach ($filters as $filter) {
        $filter = trim((string)$filter);
        if ($filter !== '') $filter_parts[] = $filter;
    }
    if ($filter_parts) $meta .= '  |  Filters: ' . implode('  |  ', $filter_parts);
    echo '<tr class="meta-row"><td colspan="' . $col_count . '">' . htmlspecialchars($meta, ENT_QUOTES, 'UTF-8') . '</td></tr>';
    echo '<tr class="spacer-row"><td colspan="' . $col_count . '"></td></tr>';
    echo '<thead><tr class="header-row">';
    foreach ($columns as $col) {
        $label = is_array($col) ? ($col['label'] ?? '') : $col;
        $align = is_array($col) ? ($col['align'] ?? 'center') : 'center';
        echo '<th class="text-' . htmlspecialchars($align, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</th>';
    }
    echo '</tr></thead><tbody>';
}

function excelCell($value, $type = 'text', $align = null, $class = '') {
    $classes = [];
    if ($type === 'number') $classes[] = 'cell-number';
    elseif ($type === 'currency') $classes[] = 'cell-currency';
    elseif ($type === 'integer') $classes[] = 'cell-integer';
    elseif ($type === 'date') $classes[] = 'cell-date';
    elseif ($type === 'datetime') $classes[] = 'cell-datetime';
    elseif ($type === 'time') $classes[] = 'cell-time';
    else $classes[] = 'cell-text';
    if ($align !== null && $align !== '') $classes[] = 'text-' . $align;
    if ($class !== '') $classes[] = $class;
    $class_attr = $classes ? ' class="' . htmlspecialchars(implode(' ', $classes), ENT_QUOTES, 'UTF-8') . '"' : '';

    if ($value === null || $value === '') {
        $display = '-';
    } elseif ($type === 'number' || $type === 'currency') {
        $display = number_format((float)$value, 2, '.', '');
    } elseif ($type === 'integer') {
        $display = (string)(int)$value;
    } else {
        $text = str_replace(["\r", "\n"], ' ', (string)$value);
        // Keep spreadsheet formula-like text from being interpreted as a formula.
        if ($type === 'text' && preg_match('/^[=+@-]/', ltrim($text)) === 1) {
            $text = "'" . $text;
        }
        $display = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
    return '<td' . $class_attr . '>' . $display . '</td>';
}

function excelStatusClass($status) {
    $s = strtolower(trim((string)$status));
    $map = [
        'complete' => 'status-complete',
        'completed' => 'status-complete',
        'paid' => 'status-paid',
        'active' => 'status-active',
        'incomplete' => 'status-incomplete',
        'partial' => 'status-partial',
        'pending' => 'status-pending',
        'planned' => 'status-pending',
        'in progress' => 'status-pending',
        'unpaid' => 'status-unpaid',
        'dropped' => 'status-dropped',
        'inactive' => 'status-inactive',
        'new' => 'status-new',
        'graduated' => 'status-graduated',
    ];
    return $map[$s] ?? '';
}

function excelEmptyRow($message = 'No records found.') {
    $col_count = $GLOBALS['excel_export_col_count'] ?? 1;
    return '<tr><td colspan="' . $col_count . '" class="text-center" style="padding:18px;color:#64748b;font-style:italic;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</td></tr>';
}

function excelExportEnd($footer = '') {
    $col_count = $GLOBALS['excel_export_col_count'] ?? 1;
    if ($footer !== '') {
        echo '<tr class="spacer-row"><td colspan="' . $col_count . '"></td></tr>';
        echo '<tr class="footer-row"><td colspan="' . $col_count . '">' . htmlspecialchars($footer, ENT_QUOTES, 'UTF-8') . '</td></tr>';
    }
    echo '</tbody></table></body></html>';
}
