<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$user = current_user();
$uid = (int)$user['id'];

$monthParam = $_GET['month'] ?? (new DateTime('now'))->format('Y-m');
try { $monthDate = new DateTime($monthParam . '-01'); } catch (Throwable $e) { $monthDate = new DateTime('first day of this month'); }

$start = (clone $monthDate)->modify('first day of this month')->format('Y-m-d');
$end = (clone $monthDate)->modify('last day of this month')->format('Y-m-d');
$workingDays = count_working_days_excl_sundays(new DateTime($start));

// Summary present days (exclude Sundays)
$stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM `attendance` WHERE `user_id`=? AND `date` BETWEEN ? AND ? AND DAYOFWEEK(`date`) != 1 AND `check_in` IS NOT NULL');
$stmt->execute([$uid, $start, $end]);
$presentDays = (int)($stmt->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);

// Detailed rows
$st = $pdo->prepare('SELECT * FROM `attendance` WHERE `user_id`=? AND `date` BETWEEN ? AND ? ORDER BY `date` ASC');
$st->execute([$uid, $start, $end]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">My Monthly Report</h1>
    <form method="get" class="d-flex align-items-center gap-2">
      <input type="month" name="month" class="form-control" style="max-width: 220px" value="<?php echo e($monthParam); ?>">
      <button class="btn btn-primary btn-sm" type="submit">Go</button>
    </form>
  </div>

  <?php $pct = $workingDays > 0 ? min(100, round($presentDays * 100 / $workingDays)) : 0; ?>
  <div class="card shadow-sm mb-3">
    <div class="card-body d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-3">
        <div class="radial" style="--value: <?php echo $pct; ?>;" data-label="<?php echo $pct; ?>%"></div>
        <div>
          <div class="fw-semibold">Month: <?php echo e($monthDate->format('F Y')); ?></div>
          <div class="text-muted small">Present: <strong><?php echo $presentDays; ?></strong> / Working days (excl. Sundays): <strong><?php echo $workingDays; ?></strong></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Date</th>
              <th>Check-in</th>
              <th>Check-out</th>
              <th>Paused</th>
              <th>Worked</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr><td colspan="5" class="text-center text-muted">No records this month.</td></tr>
            <?php else: ?>
              <?php foreach ($rows as $r): ?>
                <?php
                  $cap = $r['check_out'] ?? (new DateTime('now'))->format('Y-m-d H:i:s');
                  $paused = pause_seconds_up_to($pdo, (int)$r['id'], $cap);
                  $worked = worked_seconds($pdo, $r);
                ?>
                <tr>
                  <td><?php echo e($r['date']); ?></td>
                  <td><?php echo e($r['check_in'] ?? '-'); ?></td>
                  <td><?php echo e($r['check_out'] ?? '-'); ?></td>
                  <td><?php echo e(seconds_to_hm($paused)); ?></td>
                  <td><?php echo $worked > 0 ? e(seconds_to_hm($worked)) : '-'; ?></td>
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
