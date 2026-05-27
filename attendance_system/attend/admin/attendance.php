<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Filters
$users = $pdo->query('SELECT `id`, `name` FROM `users` WHERE `active` = 1 ORDER BY `name` ASC')->fetchAll(PDO::FETCH_ASSOC);

$start = $_GET['start'] ?? (new DateTime('first day of this month'))->format('Y-m-d');
$end = $_GET['end'] ?? (new DateTime('last day of this month'))->format('Y-m-d');
$userId = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? (int)$_GET['user_id'] : null;

// Build query for Attendance
$paramsAtt = [];
$sqlAtt = 'SELECT a.*, "attendance" as type, NULL as status, NULL as reason, u.name, u.email FROM `attendance` a JOIN `users` u ON u.id = a.user_id WHERE 1=1 ';
if ($start) { $sqlAtt .= ' AND a.date >= ?'; $paramsAtt[] = $start; }
if ($end) { $sqlAtt .= ' AND a.date <= ?'; $paramsAtt[] = $end; }
if ($userId) { $sqlAtt .= ' AND a.user_id = ?'; $paramsAtt[] = $userId; }

// Build query for Leaves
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
    return strcmp($b['date'], $a['date']); // DESC date
});

// Totals
$totalSeconds = 0;
$totalPaused = 0;
foreach ($rows as $r) {
    if ($r['type'] === 'attendance' && !empty($r['check_in']) && !empty($r['check_out'])) {
        $totalSeconds += worked_seconds($pdo, $r);
        $totalPaused += pause_seconds_up_to($pdo, (int)$r['id'], $r['check_out']);
    }
}
$totalHours = floor($totalSeconds / 3600);
$totalMins = floor(($totalSeconds % 3600) / 60);

include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Attendance Reports</h1>
    <a class="btn btn-outline-primary btn-sm" target="_blank" href="<?php echo url('admin/export.php?start=' . e($start) . '&end=' . e($end) . '&user_id=' . e($userId ?? '')); ?>">Export CSV</a>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <form class="row g-3" method="get">
        <div class="col-md-3">
          <label class="form-label">Start Date</label>
          <input class="form-control" type="date" name="start" value="<?php echo e($start); ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">End Date</label>
          <input class="form-control" type="date" name="end" value="<?php echo e($end); ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">User</label>
          <select class="form-select" name="user_id">
            <option value="">All Users</option>
            <?php foreach ($users as $u): ?>
              <option value="<?php echo $u['id']; ?>" <?php echo ($userId && (int)$userId === (int)$u['id']) ? 'selected' : ''; ?>><?php echo e($u['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3 d-flex align-items-end">
          <button class="btn btn-primary" type="submit">Filter</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="text-muted small">Results: <?php echo count($rows); ?> records</div>
        <div class="text-muted small">Total Worked: <strong><?php echo sprintf('%02dh %02dm', $totalHours, $totalMins); ?></strong></div>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>User</th>
              <th>Date</th>
              <th>Type</th>
              <th>Check-in</th>
              <th>Check-out</th>
              <th>Paused</th>
              <th>Worked</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr><td colspan="7" class="text-center text-muted">No data for selected filters.</td></tr>
            <?php else: ?>
              <?php foreach ($rows as $r): ?>
                <?php
                  if ($r['type'] === 'attendance') {
                      $cap = $r['check_out'] ?? (new DateTime('now'))->format('Y-m-d H:i:s');
                      $paused = pause_seconds_up_to($pdo, (int)$r['id'], $cap);
                      $worked = worked_seconds($pdo, $r);
                      $pausedStr = seconds_to_hm($paused);
                      $workedStr = $worked > 0 ? e(seconds_to_hm($worked)) : '-';
                      $typeLabel = '<span class="badge text-bg-success bg-opacity-10 text-success border border-success-subtle">Present</span>';
                  } else {
                      $pausedStr = '-';
                      $workedStr = '-';
                      $typeLabel = '<span class="badge text-bg-warning bg-opacity-10 text-warning border border-warning-subtle">Leave (' . e($r['reason']) . ')</span>';
                  }
                ?>
                <tr>
                  <td><?php echo e($r['name']); ?></td>
                  <td><?php echo e($r['date']); ?></td>
                  <td><?php echo $typeLabel; ?></td>
                  <td><?php echo e($r['check_in'] ?? '-'); ?></td>
                  <td><?php echo e($r['check_out'] ?? '-'); ?></td>
                  <td><?php echo e($pausedStr); ?></td>
                  <td><?php echo $workedStr; ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
