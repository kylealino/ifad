<?php
// VRP printout (myrequest?meaction=PRINT&recid=): a vehicle request / trip
// ticket, or a job order / repair request, on the FNRI letterhead (A4). What is
// not done yet (schedule, trip log, work done) prints as blank lines to fill in
// by hand. $r is Vrp\MyRequestModel::request_load().
require APPPATH . 'ThirdParty/fpdf/fpdf.php';

if (!class_exists('VrpPDF')) {
    class VrpPDF extends FPDF {
        // UTF-8 text for FPDF's Windows-1252 core fonts (ñ / Ñ)
        public static function toPdf($text) {
            $text = (string) $text;
            if (!preg_match('/[\x80-\xFF]/', $text) || !mb_check_encoding($text, 'UTF-8')) {
                return $text;
            }
            $out = @iconv('UTF-8', 'windows-1252//TRANSLIT', $text);
            return $out === false ? $text : $out;
        }
        function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '') {
            parent::Cell($w, $h, self::toPdf($txt), $border, $ln, $align, $fill, $link);
        }
        function MultiCell($w, $h, $txt, $border = 0, $align = 'J', $fill = false) {
            parent::MultiCell($w, $h, self::toPdf($txt), $border, $align, $fill);
        }
        function GetStringWidth($s) {
            return parent::GetStringWidth(self::toPdf($s));
        }
        function Footer() {
            $this->SetY(-12);
            $this->SetFont('Arial', 'I', 7);
            $this->SetTextColor(120);
            $this->Cell(0, 4, 'IFAD Portal · VRP · printed ' . date('M j, Y g:i A'), 0, 0, 'L');
            $this->Cell(0, 4, 'Page ' . $this->PageNo(), 0, 0, 'R');
        }
    }
}

$isVehicle = $r['request_type'] === 'vehicle';
$dt = fn ($v) => $v && strpos((string) $v, '0000') !== 0 ? date('M j, Y g:i A', strtotime($v)) : '';
$d = fn ($v) => $v && strpos((string) $v, '0000') !== 0 ? date('M j, Y', strtotime($v)) : '';
$range = function ($a, $b) use ($dt) {
    if (!$a) { return ''; }
    return date('Y-m-d', strtotime($a)) === date('Y-m-d', strtotime($b)) ? $dt($a) . ' - ' . date('g:i A', strtotime($b)) : $dt($a) . ' - ' . $dt($b);
};
$statusText = [
    'pending' => 'FOR APPROVAL', 'disapproved' => 'RETURNED', 'approved' => 'APPROVED - TO SCHEDULE',
    'scheduled' => 'SCHEDULED', 'in_progress' => 'IN PROGRESS', 'completed' => 'COMPLETED', 'cancelled' => 'CANCELLED',
][$r['status']] ?? strtoupper($r['status']);

$pdf = new VrpPDF('P', 'mm', 'A4');
$pdf->SetMargins(15, 12, 15);
$pdf->SetAutoPageBreak(true, 16);
$pdf->AddPage();
$W = 180;

// Letterhead
$head = ROOTPATH . 'public/assets/images/logos/fnri-header.png';
if (is_file($head)) {
    $pdf->Image($head, 15, 10, 150, 0);
    $pdf->SetY(36);
} else {
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell($W, 6, 'DOST - FOOD AND NUTRITION RESEARCH INSTITUTE', 0, 1, 'C');
    $pdf->Ln(2);
}

// Title + request no.
$pdf->SetFont('Arial', 'B', 13);
$pdf->Cell($W, 7, $isVehicle ? 'VEHICLE REQUEST AND TRIP TICKET' : 'JOB ORDER / REPAIR REQUEST', 0, 1, 'C');
$pdf->SetFont('Arial', '', 9);
$pdf->Cell($W, 5, 'No. ' . $r['request_no'] . '    ·    Filed ' . $dt($r['added_at']) . '    ·    Status: ' . $statusText, 0, 1, 'C');
$pdf->Ln(3);

// A titled box of label / value rows. Each row: [label, value] or [label, value, label2, value2]
$box = function ($title, array $rows) use ($pdf, $W) {
    if ($pdf->GetY() > 250) { $pdf->AddPage(); }
    $pdf->SetFillColor(232, 240, 240);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell($W, 6, '  ' . strtoupper($title), 1, 1, 'L', true);
    foreach ($rows as $row) {
        // the same label width everywhere, so the value columns line up
        $pairs = count($row) === 4 ? [[$row[0], $row[1], 32, 58], [$row[2], $row[3], 32, 58]] : [[$row[0], $row[1], 32, $W - 32]];
        // height: the tallest value
        $h = 6;
        $pdf->SetFont('Arial', '', 9);
        foreach ($pairs as $p) {
            $lines = max(1, (int) ceil($pdf->GetStringWidth((string) $p[1]) / max(1, $p[3] - 3)) + substr_count((string) $p[1], "\n"));
            $h = max($h, $lines * 4.6 + 1.4);
        }
        if ($pdf->GetY() + $h > 280) { $pdf->AddPage(); }
        $y = $pdf->GetY();
        $x = 15;
        foreach ($pairs as $p) {
            $pdf->SetXY($x, $y);
            $pdf->SetFont('Arial', 'B', 8);
            $pdf->Cell($p[2], $h, ' ' . $p[0], 1, 0, 'L');
            $pdf->SetFont('Arial', '', 9);
            $pdf->Rect($x + $p[2], $y, $p[3], $h);
            $pdf->SetXY($x + $p[2] + 1, $y + 0.8);
            $pdf->MultiCell($p[3] - 2, 4.6, (string) $p[1], 0, 'L');
            $x += $p[2] + $p[3];
        }
        $pdf->SetXY(15, $y + $h);
    }
    $pdf->Ln(3);
};
$blank = '______________________';

$box('Requested by', [
    ['Name', $r['requester_name'], 'Contact no.', $r['contact_no']],
    ['Division', $r['division'], 'Section', $r['section']],
]);

if ($isVehicle) {
    $box('Trip', [
        ['Destination', $r['destination']],
        ['Purpose', (string) $r['purpose']],
        ['Date / time', $range($r['trip_from'], $r['trip_to'])],
        ['Passengers', (string) $r['passenger_count'], 'Vehicle type', $r['vehicle_type_pref']],
        ['Names', trim((string) $r['passengers']) !== '' ? (string) $r['passengers'] : '-'],
    ]);
} else {
    $box('Job order', [
        ['Kind of work', $r['job_category'], 'Priority', $r['priority']],
        ['Location', $r['location']],
        ['Facility / equip.', $r['asset_name'] ? trim(($r['asset_code'] ? $r['asset_code'] . ' · ' : '') . $r['asset_name']) : ($r['job_plate_no'] ? 'Vehicle ' . $r['job_plate_no'] . ' · ' . $r['job_vehicle_name'] : '-'), 'Needed by', $d($r['preferred_date'])],
        ['Work requested', (string) $r['purpose']],
    ]);
}

$decided = $r['is_approved'] == 1 || $r['is_disapproved'] == 1;
$box('Approval', [
    ['Decision', $decided ? ($r['is_approved'] == 1 ? 'APPROVED' : 'DISAPPROVED') : $blank, 'Date', $decided ? $dt($r['approved_at']) : $blank],
    ['By', $decided ? $r['approver_name'] : $blank],
    ['Remarks', $r['remarks'] !== '' ? $r['remarks'] : ($decided ? '-' : $blank)],
]);

$sched = $r['is_scheduled'] == 1;
$box('Schedule and assignment', $isVehicle ? [
    ['Vehicle', $sched ? $r['plate_no'] . ' · ' . $r['vehicle_name'] : $blank, 'Driver', $sched ? $r['driver_name'] : $blank],
    ['Schedule', $sched ? $range($r['schedule_start'], $r['schedule_end']) : $blank],
    ['Notes', $r['schedule_notes'] !== '' ? $r['schedule_notes'] : '-'],
] : [
    ['Assigned to', $sched ? $r['assigned_to'] : $blank],
    ['Schedule', $sched ? $range($r['schedule_start'], $r['schedule_end']) : $blank],
    ['Notes', $r['schedule_notes'] !== '' ? $r['schedule_notes'] : '-'],
]);

$started = $r['is_started'] == 1;
$done = $r['is_completed'] == 1;
if ($isVehicle) {
    $km = $done ? max(0, (int) $r['odometer_end'] - (int) $r['odometer_start']) : 0;
    $box('Trip ticket (utilization)', [
        ['Time out', $started ? $dt($r['actual_start']) : $blank, 'Time in', $done ? $dt($r['actual_end']) : $blank],
        ['Odometer out', $started ? number_format((int) $r['odometer_start']) . ' km' : $blank, 'Odometer in', $done ? number_format((int) $r['odometer_end']) . ' km' : $blank],
        ['Distance', $done ? number_format($km) . ' km' : $blank, 'Fuel used', $done ? ((float) $r['fuel_liters'] > 0 ? number_format((float) $r['fuel_liters'], 2) . ' L (estimated)' : '-') : $blank],
        ['Fuel cost', $done ? ((float) $r['fuel_cost'] > 0 ? 'P' . number_format((float) $r['fuel_cost'], 2) : '-') : $blank, 'Receipt', $done ? (count($r['receipts'] ?? []) ? count($r['receipts']) . ' attached' : '-') : $blank],
        ['Notes', $r['service_notes'] !== '' ? $r['service_notes'] : ($done ? '-' : $blank)],
    ]);
} else {
    $box('Service implementation', [
        ['Started', $started ? $dt($r['actual_start']) : $blank, 'Finished', $done ? $dt($r['actual_end']) : $blank],
        ['Work done', $done ? (string) $r['work_done'] : $blank . $blank],
        ['Materials / parts', $done && trim((string) $r['materials']) !== '' ? (string) $r['materials'] : ($done ? '-' : $blank . $blank)],
        ['Cost', $done ? 'P' . number_format((float) $r['service_cost'], 2) : $blank],
    ]);
}

if ($r['rating'] > 0) {
    $fbRows = [['Rating', $r['rating'] . ' of 5 (' . (\App\Models\Vrp\MyRequestModel::RATING_LABELS[(int) $r['rating']] ?? '') . ')', 'Given', $dt($r['feedback_at'])]];
    if (trim((string) ($r['feedback_tags'] ?? '')) !== '') {
        $fbRows[] = [(int) $r['rating'] <= 3 ? 'What went wrong' : 'What went well', str_replace('; ', ', ', (string) $r['feedback_tags'])];
    }
    $fbRows[] = ['Comments', trim((string) $r['feedback']) !== '' ? (string) $r['feedback'] : '-'];
    $box('Feedback', $fbRows);
}
if ($r['is_cancelled'] == 1) {
    $box('Cancelled', [['On', $dt($r['cancelled_at'])], ['Reason', $r['cancel_reason']]]);
}

// Signatures
if ($pdf->GetY() > 245) { $pdf->AddPage(); }
$pdf->Ln(4);
$signs = $isVehicle
    ? [['Requested by', $r['requester_name']], ['Approved by', $decided && $r['is_approved'] == 1 ? $r['approver_name'] : ''], ['Driver', $sched ? $r['driver_name'] : '']]
    : [['Requested by', $r['requester_name']], ['Approved by', $decided && $r['is_approved'] == 1 ? $r['approver_name'] : ''], ['Work done by', $sched ? $r['assigned_to'] : ''], ['Accepted by', $done ? $r['requester_name'] : '']];
$cw = $W / count($signs);
$y = $pdf->GetY();
foreach ($signs as $i => $s) {
    $x = 15 + $i * $cw;
    $pdf->SetXY($x, $y);
    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell($cw, 4, $s[0] . ':', 0, 0, 'L');
    $pdf->SetXY($x + 3, $y + 14);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell($cw - 6, 5, strtoupper((string) $s[1]), 'T', 0, 'C');
    $pdf->SetXY($x + 3, $y + 19);
    $pdf->SetFont('Arial', '', 7);
    $pdf->Cell($cw - 6, 4, 'Signature over printed name / date', 0, 0, 'C');
}

$pdf->Output('I', $r['request_no'] . '.pdf');
exit;
