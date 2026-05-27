<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';
$userId = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? (int)$_GET['user_id'] : null;

// Build query for Attendance
$paramsAtt = [];
$sqlAtt = 'SELECT a.*, "attendance" as type, NULL as status, NULL as reason, u.name, u.email FROM `attendance` a JOIN `users` u ON u.id = a.user_id WHERE 1=1 ';
if ($start) { $sqlAtt .= ' AND a.date >= ?'; $paramsAtt[] = $start; }
if ($end) { $sqlAtt .= ' AND a.date <= ?'; $paramsAtt[] = $end; }
if ($userId) { $sqlAtt .= ' AND a.user_id = ?'; $paramsAtt[] = $userId; }

// Build query for Leaves (Approved only)
$paramsLeave = [];
$sqlLeave = 'SELECT l.id, l.user_id, l.date, NULL as check_in, NULL as check_out, NULL as note, l.created_at, l.updated_at, "leave" as type, l.status, l.reason, u.name, u.email FROM `leaves` l JOIN `users` u ON u.id = l.user_id WHERE l.status = "approved" ';
if ($start) { $sqlLeave .= ' AND l.date >= ?'; $paramsLeave[] = $start; }
if ($end) { $sqlLeave .= ' AND l.date <= ?'; $paramsLeave[] = $end; }
if ($userId) { $sqlLeave .= ' AND l.user_id = ?'; $paramsLeave[] = $userId; }

// Execute both
$stmtAtt = $pdo->prepare($sqlAtt);
$stmtAtt->execute($paramsAtt);
$rowsAtt = $stmtAtt->fetchAll(PDO::FETCH_ASSOC);

$stmtLeave = $pdo->prepare($sqlLeave);
$stmtLeave->execute($paramsLeave);
$rowsLeave = $stmtLeave->fetchAll(PDO::FETCH_ASSOC);

// Merge and sort
$rows = array_merge($rowsAtt, $rowsLeave);
usort($rows, function($a, $b) {
    if ($a['date'] === $b['date']) {
        return strcmp($a['name'], $b['name']);
    }
    return strcmp($a['date'], $b['date']); // ASC date for export
});

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="attendance_export.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Name', 'Email', 'Date', 'Type/Reason', 'Check-in', 'Check-out', 'Paused Hours', 'Worked Hours']);

foreach ($rows as $r) {
    if ($r['type'] === 'attendance') {
        $type = 'Present';
        $checkIn = $r['check_in'];
        $checkOut = $r['check_out'];
        $pausedH = '0.00';
        $workedH = '0.00';
        if (!empty($r['check_in']) && !empty($r['check_out'])) {
            $pausedSecs = pause_seconds_up_to($pdo, (int)$r['id'], $r['check_out']);
            $workedSecs = worked_seconds($pdo, $r);
            $pausedH = sprintf('%.2f', $pausedSecs / 3600);
            $workedH = sprintf('%.2f', $workedSecs / 3600);
        }
    } else {
        $type = 'Leave (' . $r['reason'] . ')';
        $checkIn = '-';
        $checkOut = '-';
        $pausedH = '-';
        $workedH = '-';
    }
    
    fputcsv($out, [$r['name'], $r['email'], $r['date'], $type, $checkIn, $checkOut, $pausedH, $workedH]);
}

fclose($out);
exit;
