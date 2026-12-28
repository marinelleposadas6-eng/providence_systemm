<?php
require '../config/session.php';
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'program_officer') {
    header("Location: ../auth/login_program_officer.php");
    exit();

}

require '../config/db.php';
require '../config/scholars_functions.php';

$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : (int)(date('n') >= 7 ? date('Y') : date('Y') - 1);
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$autoprint = isset($_GET['autoprint']) ? (int)$_GET['autoprint'] : 0;

$stmt = $conn->prepare("SELECT t.*, s.name as scholar_name, s.school as scholar_school, s.scholar_type as scholar_type FROM tuitions t LEFT JOIN scholars s ON t.scholar_id = s.id WHERE t.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$tui = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tui) {
    header("Location: tuition.php?year=$selected_year");
    exit();

}

$scholar_type = trim($tui['scholar_type'] ?? '');
$sailing = null;
$tip = $conn->prepare("SELECT grant_amount FROM scholar_types WHERE name = ? AND year = ? AND brand_id = ? LIMIT 1");
$tip->bind_param("sii", $scholar_type, $selected_year, $tui['brand_id']);
$tip->execute();
$tp_row = $tip->get_result()->fetch_assoc();
$tip->close();
if ($tp_row && $tp_row['grant_amount'] !== null) {
    $sailing = (float)$tp_row['grant_amount'];
}

$tuition_fee = (float)$tui['tuition_fee'];
$total = (float)$tui['total_fee'];
$paid = (float)$tui['amount_paid'];
$balance = max(0, $total - $paid);
if ($total > 0 && $paid >= $total) {
    $status = 'Paid';
} elseif ($paid > 0) {
    $status = 'Partial';
} else {
    $status = 'Unpaid';
}
$status_class = 'status-' . strtolower($status);

$receipt_no = 'OR-' . $selected_year . '-' . str_pad((string)$tui['id'], 5, '0', STR_PAD_LEFT);
$or_display = !empty($tui['or_number']) ? $tui['or_number'] : $receipt_no;
$payment_method = !empty($tui['payment_method']) ? $tui['payment_method'] : 'Cash';
$received_from = $tui['scholar_name'] ?: 'Scholar #' . $tui['scholar_id'];
$actor = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$issuer_res = $conn->query("SELECT COALESCE(NULLIF(full_name,''), username) as nm FROM program_officers WHERE username = '" . $conn->real_escape_string($actor) . "'");
$issuer = $issuer_res && $issuer_res->num_rows ? $issuer_res->fetch_assoc()['nm'] : $actor;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt</title>
    <?php include __DIR__ . '/../partials/favicon.php'; ?>
    <?php echo systemThemeCss(); ?>
    <style>
        :root { --ink: #111827; --muted: #64748b; --line: #e2e8f0; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', 'Inter', Arial, sans-serif;
            background: #eef2f7;
            margin: 0;
            padding: 24px 14px;
            color: var(--ink);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .print-actions { text-align: center; margin-bottom: 18px; }
        .print-actions .btn {
            display: inline-block;
            margin: 0 5px;
            padding: 9px 20px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-print { background: var(--primary); color: #fff; }
        .btn-back { background: #e2e8f0; color: #334155; }

        .receipt {
            width: 360px;
            max-width: 100%;
            margin: 0 auto;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .08);
            padding: 20px 22px 18px;
            font-size: 12px;
            line-height: 1.45;
        }

        .r-head { text-align: center; padding-bottom: 12px; border-bottom: 1px dashed var(--line); }
        .r-brand { font-size: 19px; font-weight: 800; letter-spacing: 3px; color: var(--ink); }
        .r-sub { margin-top: 4px; font-size: 10px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: var(--primary); }

        .r-group { padding: 10px 0; border-bottom: 1px dashed var(--line); }
        .r-row { display: grid; grid-template-columns: 1fr auto; gap: 10px; padding: 3px 0; }
        .r-row + .r-row { margin-top: 2px; }
        .r-row .lbl { color: var(--muted); }
        .r-row .val { font-weight: 600; text-align: right; word-break: break-word; }
        .r-row .val.wrap { text-align: left; }

        table.r-items { width: 100%; border-collapse: collapse; margin: 4px 0 0; }
        table.r-items th {
            padding: 8px 0 6px;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: .8px;
            text-transform: uppercase;
            color: var(--muted);
            text-align: left;
            border-bottom: 1px solid var(--line);
        }
        table.r-items th.num, table.r-items td.num { text-align: right; white-space: nowrap; }
        table.r-items td { padding: 6px 0; border-bottom: 1px dashed var(--line); color: #334155; }
        table.r-items tbody tr:last-child td { border-bottom: none; }
        table.r-items td.num { font-variant-numeric: tabular-nums; font-weight: 600; color: var(--ink); }
        table.r-items tr.r-total td { font-weight: 700; color: var(--ink); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }

        .r-status { display: flex; align-items: center; justify-content: space-between; padding: 10px 0 2px; }
        .r-status .lbl { color: var(--muted); }
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .status-paid { background: #dcfce7; color: #15803d; }
        .status-partial { background: #fef3c7; color: #b45309; }
        .status-unpaid { background: #fee2e2; color: #b91c1c; }

        .r-images { display: flex; gap: 8px; margin: 10px 0 0; }
        .r-images figure { flex: 1; margin: 0; border: 1px solid var(--line); border-radius: 8px; padding: 6px; background: #f8fafc; text-align: center; }
        .r-images figcaption { font-size: 8.5px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; color: var(--muted); margin-bottom: 5px; }
        .r-images img { max-width: 100%; max-height: 90px; object-fit: contain; border-radius: 5px; display: block; margin: 0 auto; }

        .sign-area { display: flex; gap: 16px; margin-top: 16px; text-align: center; font-size: 9.5px; }
        .sign-area .block { flex: 1; color: var(--muted); font-weight: 700; letter-spacing: .5px; text-transform: uppercase; }
        .sign-area .line { border-top: 1px solid #64748b; margin: 30px 2px 5px; padding-top: 5px; color: var(--ink); font-size: 11px; font-weight: 700; text-transform: none; letter-spacing: normal; }
        .sign-area .role { display: block; margin-top: 1px; font-weight: 400; text-transform: none; letter-spacing: normal; color: var(--muted); font-size: 9px; }

        @media print {
            body { background: #fff; padding: 0; }
            .print-actions { display: none !important; }
            .receipt { width: 100%; max-width: 100%; box-shadow: none; border-radius: 0; border: none; padding: 4px 6px; }
        }
    </style>
</head>
<body>
    <div class="print-actions">
        <button type="button" class="btn btn-print" onclick="window.print()">Print Receipt</button>
        <a href="tuition.php?year=<?php echo $selected_year; ?>" class="btn btn-back">Back to Tuition</a>
    </div>

    <div class="receipt">
        <div class="r-head">
            <div class="r-brand">PROVIDENCE</div>
            <div class="r-sub">Official Receipt</div>
        </div>

        <div class="r-group">
            <div class="r-row"><span class="lbl">OR No.</span><span class="val"><?php echo htmlspecialchars($or_display); ?></span></div>
            <div class="r-row"><span class="lbl">Date Paid</span><span class="val"><?php echo $tui['date_paid'] ? date('M d, Y', strtotime($tui['date_paid'])) : date('M d, Y'); ?></span></div>
            <div class="r-row"><span class="lbl">School Year</span><span class="val"><?php echo format_school_year((int)$tui['school_year']); ?></span></div>
            <div class="r-row"><span class="lbl">Semester</span><span class="val"><?php echo htmlspecialchars($tui['semester']); ?></span></div>
            <div class="r-row"><span class="lbl">Payment Method</span><span class="val"><?php echo htmlspecialchars($payment_method); ?></span></div>
            <?php if ($payment_method == 'Check' && !empty($tui['check_number'])): ?>
                <div class="r-row"><span class="lbl">Check Number</span><span class="val"><?php echo htmlspecialchars($tui['check_number']); ?></span></div>
            <?php endif; ?>
        </div>

        <div class="r-group">
            <div class="r-row"><span class="lbl">Received from</span><span class="val"><?php echo htmlspecialchars($received_from); ?></span></div>
            <div class="r-row"><span class="lbl">Scholarship Incharge</span><span class="val"><?php echo htmlspecialchars($scholar_type !== '' ? $scholar_type : 'Not assigned'); ?></span></div>
            <div class="r-row"><span class="lbl">School</span><span class="val"><?php echo htmlspecialchars($tui['scholar_school'] ?? '-'); ?></span></div>
        </div>

        <table class="r-items">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="num">Amount (PHP)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php echo $tui['semester'] . ' Tuition - ' . format_school_year((int)$tui['school_year']); ?></td>
                    <td class="num">&#8369;<?php echo number_format($tuition_fee, 2); ?></td>
                </tr>
                <tr class="r-total">
                    <td>Total</td>
                    <td class="num">&#8369;<?php echo number_format($total, 2); ?></td>
                </tr>
                <tr>
                    <td>Amount Paid</td>
                    <td class="num">&#8369;<?php echo number_format($paid, 2); ?></td>
                </tr>
                <tr>
                    <td>Balance</td>
                    <td class="num">&#8369;<?php echo number_format($balance, 2); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="r-status">
            <span class="lbl">Payment Status</span>
            <span class="status-badge <?php echo $status_class; ?>"><?php echo $status; ?></span>
        </div>

        <?php if (!empty($tui['check_image']) || !empty($tui['cash_receipt_image'])): ?>
            <div class="r-images">
                <?php if (!empty($tui['check_image'])): ?>
                    <figure>
                        <figcaption>Check</figcaption>
                        <a href="../<?php echo htmlspecialchars($tui['check_image']); ?>" target="_blank"><img src="../<?php echo htmlspecialchars($tui['check_image']); ?>" alt="Check"></a>
                    </figure>
                <?php endif; ?>
                <?php if (!empty($tui['cash_receipt_image'])): ?>
                    <figure>
                        <figcaption>Cash Receipt</figcaption>
                        <a href="../<?php echo htmlspecialchars($tui['cash_receipt_image']); ?>" target="_blank"><img src="../<?php echo htmlspecialchars($tui['cash_receipt_image']); ?>" alt="Cash receipt"></a>
                    </figure>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="sign-area">
            <div class="block">Received By
                <div class="line"><?php echo htmlspecialchars($issuer); ?></div>
                <span class="role">Program Officer</span>
            </div>
            <div class="block">Approved By
                <div class="line">&nbsp;</div>
                <span class="role">Program Coordinator / Parish</span>
            </div>
        </div>
    </div>

    <?php if ($autoprint): ?>
    <script>window.addEventListener('load', function(){ window.print(); });</script>
    <?php endif; ?>
</body>
</html>
