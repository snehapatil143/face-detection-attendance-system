<?php
// Misc helpers
$GLOBALS['config'] = require __DIR__ . '/../config.php';

function url(string $path = ''): string {
    $base = rtrim($GLOBALS['config']['app_url'] ?? '', '/');
    $path = ltrim($path, '/');
    return $base . '/' . $path;
}

function e(?string $str): string { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }

function now_utc(): string { return gmdate('Y-m-d H:i:s'); }

function today_local(): string { return (new DateTime('now'))->format('Y-m-d'); }

function dt_diff_human(?string $start, ?string $end): string {
    if (!$start || !$end) return '-';
    try {
        $a = new DateTime($start);
        $b = new DateTime($end);
        $interval = $a->diff($b);
        $hours = ($interval->days * 24) + $interval->h;
        $mins = $interval->i;
        return sprintf('%02dh %02dm', $hours, $mins);
    } catch (Throwable $e) {
        return '-';
    }
}

function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function seconds_to_hm(int $seconds): string {
    if ($seconds <= 0) return '00h 00m';
    $hours = intdiv($seconds, 3600);
    $mins = intdiv($seconds % 3600, 60);
    return sprintf('%02dh %02dm', $hours, $mins);
}

// Pause helpers
function pause_seconds_up_to(PDO $pdo, int $attendanceId, string $capTime): int {
    $sql = 'SELECT COALESCE(SUM(TIMESTAMPDIFF(SECOND, `start_time`, COALESCE(`end_time`, ?))), 0) AS s
            FROM `attendance_pauses` WHERE `attendance_id` = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$capTime, $attendanceId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int)($row['s'] ?? 0);
}

function attendance_is_paused(PDO $pdo, int $attendanceId): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM `attendance_pauses` WHERE `attendance_id` = ? AND `end_time` IS NULL');
    $stmt->execute([$attendanceId]);
    return ((int)($stmt->fetch(PDO::FETCH_ASSOC)['c'] ?? 0)) > 0;
}

function worked_seconds(PDO $pdo, array $att): int {
    if (empty($att['check_in']) || empty($att['check_out'])) return 0;
    try {
        $start = new DateTime($att['check_in']);
        $end = new DateTime($att['check_out']);
        $raw = max(0, $end->getTimestamp() - $start->getTimestamp());
        $paused = pause_seconds_up_to($pdo, (int)$att['id'], $att['check_out']);
        return max(0, $raw - $paused);
    } catch (Throwable $e) {
        return 0;
    }
}

function count_working_days_excl_sundays(DateTime $monthStart): int {
    $start = (clone $monthStart)->modify('first day of this month')->setTime(0,0,0);
    $end = (clone $monthStart)->modify('last day of this month')->setTime(23,59,59);
    $count = 0;
    for ($d = clone $start; $d <= $end; $d->modify('+1 day')) {
        // 0 (for Sunday) through 6 (for Saturday) in PHP: format 'w'
        if ((int)$d->format('w') === 0) continue; // skip Sunday
        $count++;
    }
    return $count;
}
