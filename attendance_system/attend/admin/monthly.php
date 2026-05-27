<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$monthParam = $_GET['month'] ?? (new DateTime('now'))->format('Y-m');
try { $monthDate = new DateTime($monthParam . '-01'); } catch (Throwable $e) { $monthDate = new DateTime('first day of this month'); }

$start = (clone $monthDate)->modify('first day of this month')->format('Y-m-d');
$end = (clone $monthDate)->modify('last day of this month')->format('Y-m-d');

// Working days excluding Sundays in this month
$workingDays = count_working_days_excl_sundays(new DateTime($start));

// Aggregate present days per user excluding Sundays
$sql = 'SELECT u.id, u.name, u.email,
        SUM(CASE WHEN a.id IS NOT NULL AND DAYOFWEEK(a.date) != 1 AND a.check_in IS NOT NULL THEN 1 ELSE 0 END) AS present_days
        FROM `users` u
        LEFT JOIN `attendance` a ON a.user_id = u.id AND a.date BETWEEN ? AND ?
        GROUP BY u.id, u.name, u.email
        ORDER BY u.role DESC, u.name ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute([$start, $end]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Monthly Dashboard</h1>
    <form method="get" class="d-flex align-items-center gap-2">
      <input type="month" name="month" class="form-control" style="max-width: 220px" value="<?php echo e($monthParam); ?>">
      <button class="btn btn-primary btn-sm" type="submit">Go</button>
    </form>
  </div>

  <p class="text-muted">Month: <strong><?php echo e($monthDate->format('F Y')); ?></strong> • Working days (excl. Sundays): <strong><?php echo $workingDays; ?></strong></p>

  <div class="row g-3">
    <?php foreach ($rows as $r): ?>
      <?php $present = (int)($r['present_days'] ?? 0); $pct = $workingDays > 0 ? min(100, round($present * 100 / $workingDays)) : 0; ?>
      <div class="col-12 col-sm-6 col-md-4 col-lg-3">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <div class="radial" style="--value: <?php echo $pct; ?>;" data-label="<?php echo $pct; ?>%"></div>
              <div class="text-end">
                <div class="fw-semibold"><?php echo e($r['name']); ?></div>
                <div class="text-muted small"><?php echo e($r['email']); ?></div>
                <div class="small text-muted"><?php echo $present; ?> / <?php echo $workingDays; ?> days</div>
              </div>
            </div>
          </div>
          <div class="card-footer bg-white d-flex justify-content-between">
            <a class="btn btn-sm btn-outline-primary" href="<?php echo url('admin/attendance.php?start=' . e($start) . '&end=' . e($end) . '&user_id=' . (int)$r['id']); ?>">View Details</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
