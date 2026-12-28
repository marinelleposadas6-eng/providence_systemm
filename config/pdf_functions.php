<?php

require_once __DIR__ . '/lib/fpdf.php';

function pdf_text($text)
{
    $text = str_replace(['₱ ', '₱', "\r\n", "\r", "\n", "\t"], ['PHP ', 'PHP ', ' ', ' ', ' '], (string)$text);
    if (function_exists('mb_convert_encoding')) {
        $converted = @mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        if ($converted !== false) {
            return $converted;
        }
    }
    return utf8_decode($text);
}

class ScholarPdfExport extends FPDF
{
    public static function colorFromHex($hex)
    {
        $hex = ltrim(trim((string)$hex), '#');
        if (preg_match('/^[0-9a-fA-F]{6}$/', $hex) !== 1) {
            return [6, 78, 59];
        }
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    public $brand = 'Providence Scholarship Program';
    public $report_title = 'List of Scholars';
    public $report_subtitle = '';
    public $report_meta = '';
    public $footer_label = '';
    public $columns = [];
    public $table_x = 0;
    public $table_width = 0;
    public $header_bottom = 0;
    public $body_bottom = 0;
    public $theme_color = [6, 78, 59];

    public function Header()
    {
        $x = $this->table_x;
        $w = $this->table_width;

        $this->SetXY($x, 14);
        $this->SetFont('Helvetica', 'B', 13);
        $this->SetTextColor($this->theme_color[0], $this->theme_color[1], $this->theme_color[2]);
        $this->Cell($w, 16, pdf_text($this->brand), 0, 2, 'L');

        $this->SetFont('Helvetica', 'B', 10);
        $this->SetTextColor(51, 65, 85);
        $this->Cell($w, 13, pdf_text($this->report_title), 0, 2, 'L');

        if ($this->report_subtitle !== '') {
            $this->SetFont('Helvetica', 'B', 8.5);
            $this->SetTextColor(51, 65, 85);
            $this->Cell($w, 11, pdf_text($this->report_subtitle), 0, 2, 'L');
        }

        if ($this->report_meta !== '') {
            $this->SetFont('Helvetica', '', 7);
            $this->SetTextColor(100, 116, 139);
            $lines = $this->wrapLines(pdf_text($this->report_meta), $w, 7, false);
            foreach (array_slice($lines, 0, 2) as $line) {
                $this->Cell($w, 9, $line, 0, 2, 'L');
            }
        }

        $this->Ln(3);
        $head_lines = [];
        foreach ($this->columns as $col) {
            $head_lines[] = count($this->wrapLines(pdf_text($col['label']), $col['width'] - 4, 6, true));
        }
        $head_height = max($head_lines) * 7.2 + 5;

        $y = $this->GetY();
        $this->header_bottom = $y;
        $this->SetFillColor($this->theme_color[0], $this->theme_color[1], $this->theme_color[2]);
        $this->SetDrawColor($this->theme_color[0], $this->theme_color[1], $this->theme_color[2]);
        $this->SetTextColor(255, 255, 255);
        $this->SetLineWidth(0.4);
        $this->Rect($x, $y, $w, $head_height, 'FD');

        $cx = $x;
        foreach ($this->columns as $i => $col) {
            $lines = $this->wrapLines(pdf_text($col['label']), $col['width'] - 4, 6, true);
            $line_y = $y + 2.5;
            foreach ($lines as $line) {
                $this->SetXY($cx + 2, $line_y);
                $this->SetFont('Helvetica', 'B', 6);
                $this->Cell($col['width'] - 4, 7.2, $line, 0, 0, $col['align']);
                $line_y += 7.2;
            }
            if ($i > 0) {
                $this->SetDrawColor(255, 255, 255);
                $this->SetLineWidth(0.2);
                $this->Line($cx, $y, $cx, $y + $head_height);
            }
            $cx += $col['width'];
        }
        $this->SetXY($x, $y + $head_height);
    }

    public function Footer()
    {
        $y = $this->GetPageHeight() - 21;
        $this->SetDrawColor(203, 213, 225);
        $this->SetLineWidth(0.4);
        $this->Line($this->table_x, $y - 4, $this->table_x + $this->table_width, $y - 4);
        $this->SetFont('Helvetica', '', 7.5);
        $this->SetTextColor(100, 116, 139);
        $this->SetXY($this->table_x, $y);
        $this->Cell($this->table_width * 0.75, 10, pdf_text($this->footer_label), 0, 0, 'L');
        $this->Cell($this->table_width * 0.25, 10, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R');
    }

    public function wrapLines($text, $maxWidth, $size, $bold = false)
    {
        $text = trim(preg_replace('/\s+/', ' ', (string)$text));
        if ($text === '') {
            return [''];
        }
        $this->SetFont('Helvetica', $bold ? 'B' : '', $size);
        $lines = [];
        $current = '';
        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $candidate = $current . $text[$i];
            if ($this->GetStringWidth($candidate) > $maxWidth && $current !== '') {
                $lines[] = $current;
                $current = trim($text[$i]);
            } else {
                $current = $candidate;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        return $lines;
    }

    public function drawRow($cells, $alt = false, $size = 5.6, $line_height = 7, $max_lines = 3)
    {
        $wrapped = [];
        $max = 1;
        foreach ($cells as $i => $cell) {
            $col = $this->columns[$i];
            $text = pdf_text($cell['text'] ?? '');
            $lines = $this->wrapLines($text, $col['width'] - 4, $size, !empty($cell['bold']));
            if (count($lines) > $max_lines) {
                $lines = array_slice($lines, 0, $max_lines);
                $last = $lines[$max_lines - 1];
                while ($last !== '' && $this->GetStringWidth($last . '...') > $col['width'] - 4) {
                    $last = substr($last, 0, -1);
                }
                $lines[$max_lines - 1] = rtrim($last) . '...';
            }
            $wrapped[$i] = $lines;
            $max = max($max, count($lines));
        }
        $row_height = $max * $line_height + 3;

        if ($this->GetY() + $row_height > $this->body_bottom) {
            $this->AddPage();
        }

        $y = $this->GetY();
        $x = $this->table_x;
        if ($alt) {
            $this->SetFillColor(241, 245, 249);
            $this->Rect($x, $y, $this->table_width, $row_height, 'F');
        }

        foreach ($cells as $i => $cell) {
            $col = $this->columns[$i];
            if (isset($cell['fill'])) {
                $this->SetFillColor($cell['fill'][0], $cell['fill'][1], $cell['fill'][2]);
                $this->Rect($x, $y, $col['width'], $row_height, 'F');
            }
            $color = $cell['color'] ?? [31, 41, 55];
            $this->SetTextColor($color[0], $color[1], $color[2]);
            $this->SetFont('Helvetica', !empty($cell['bold']) ? 'B' : '', $size);
            $line_y = $y + 1.5;
            foreach ($wrapped[$i] as $line) {
                $this->SetXY($x + 2, $line_y);
                $this->Cell($col['width'] - 4, $line_height, $line, 0, 0, $col['align']);
                $line_y += $line_height;
            }
            $x += $col['width'];
        }

        $this->SetDrawColor(203, 213, 225);
        $this->SetLineWidth(0.25);
        $this->Line($this->table_x, $y + $row_height, $this->table_x + $this->table_width, $y + $row_height);
        $this->SetXY($this->table_x, $y + $row_height);
    }

    public function finishTable()
    {
        $this->SetDrawColor(203, 213, 225);
        $this->SetLineWidth(0.25);
        $x = $this->table_x;
        foreach ($this->columns as $i => $col) {
            if ($i > 0) {
                $this->Line($x, $this->header_bottom, $x, $this->GetY());
            }
            $x += $col['width'];
        }
        $this->Line($this->table_x, $this->header_bottom, $this->table_x, $this->GetY());
        $this->Line($this->table_x + $this->table_width, $this->header_bottom, $this->table_x + $this->table_width, $this->GetY());
    }
}
