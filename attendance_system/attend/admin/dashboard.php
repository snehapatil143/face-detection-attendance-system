<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Stats
$totalUsers = (int)$pdo->query('SELECT COUNT(*) AS c FROM `users`')->fetch(PDO::FETCH_ASSOC)['c'];
$activeUsers = (int)$pdo->query('SELECT COUNT(*) AS c FROM `users` WHERE `active` = 1')->fetch(PDO::FETCH_ASSOC)['c'];

$today = (new DateTime('now'))->format('Y-m-d');
$stmtIn = $pdo->prepare('SELECT COUNT(*) AS c FROM `attendance` WHERE `date` = ? AND `check_in` IS NOT NULL');
$stmtIn->execute([$today]);
$todayCheckins = (int)$stmtIn->fetch(PDO::FETCH_ASSOC)['c'];

$stmtOut = $pdo->prepare('SELECT COUNT(*) AS c FROM `attendance` WHERE `date` = ? AND `check_out` IS NOT NULL');
$stmtOut->execute([$today]);
$todayCheckouts = (int)$stmtOut->fetch(PDO::FETCH_ASSOC)['c'];

// Recent attendance across team
$recent = $pdo->query('SELECT a.*, u.name, u.email FROM `attendance` a JOIN `users` u ON u.id = a.user_id ORDER BY a.`date` DESC, a.id DESC LIMIT 12')->fetchAll(PDO::FETCH_ASSOC);

// Currently Active Users (Checked in today, not checked out)
$activeNow = $pdo->query('SELECT a.*, u.name, u.email FROM `attendance` a JOIN `users` u ON u.id = a.user_id WHERE a.date = CURDATE() AND a.check_in IS NOT NULL AND a.check_out IS NULL ORDER BY a.check_in DESC')->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center mb-5">
    <div>
        <h1 class="h3 fw-bold mb-1">Dashboard</h1>
        <p class="text-muted mb-0">Overview of system performance and attendance.</p>
    </div>
    <div class="text-end">
        <div class="fw-medium text-dark"><?php echo date('l, F j, Y'); ?></div>
        <div class="small text-muted">Server Time</div>
    </div>
  </div>

  <!-- Stats Row -->
  <div class="row g-4 mb-5">
    <div class="col-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="icon-wrap bg-primary-subtle text-primary rounded-4 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; font-size: 1.5rem;">
            <i class="bi bi-people"></i>
          </div>
          <div>
            <div class="text-muted small fw-medium text-uppercase ls-wide">Total Users</div>
            <div class="h3 mb-0 fw-bold tracking-tight"><?php echo $totalUsers; ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="icon-wrap bg-success-subtle text-success rounded-4 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; font-size: 1.5rem;">
            <i class="bi bi-person-check"></i>
          </div>
          <div>
            <div class="text-muted small fw-medium text-uppercase ls-wide">Active Now</div>
            <div class="h3 mb-0 fw-bold tracking-tight"><?php echo $activeUsers; ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="icon-wrap bg-info-subtle text-info rounded-4 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; font-size: 1.5rem;">
            <i class="bi bi-box-arrow-in-right"></i>
          </div>
          <div>
            <div class="text-muted small fw-medium text-uppercase ls-wide">Check-ins</div>
            <div class="h3 mb-0 fw-bold tracking-tight"><?php echo $todayCheckins; ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="icon-wrap bg-warning-subtle text-warning rounded-4 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; font-size: 1.5rem;">
            <i class="bi bi-box-arrow-right"></i>
          </div>
          <div>
            <div class="text-muted small fw-medium text-uppercase ls-wide">Check-outs</div>
            <div class="h3 mb-0 fw-bold tracking-tight"><?php echo $todayCheckouts; ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Active Users Card -->
  <div class="card border-0 shadow-sm mb-5 overflow-hidden">
     <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
        <div>
            <h2 class="h5 fw-bold mb-0">Currently Active</h2>
            <p class="text-muted small mb-0">Users currently checked in and working</p>
        </div>
        <span class="badge bg-success-subtle text-success rounded-pill px-3">Live</span>
     </div>
     <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">User</th>
                        <th>Check-in Time</th>
                        <th>Duration</th>
                        <th class="text-end pe-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activeNow)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-5">No active users at the moment.</td></tr>
                    <?php else: ?>
                        <?php foreach ($activeNow as $a): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar-placeholder rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; font-size: 0.85rem;">
                                            <?php echo strtoupper(substr($a['name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-semibold text-dark"><?php echo e($a['name']); ?></div>
                                            <div class="small text-muted"><?php echo e($a['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2 text-secondary">
                                        <i class="bi bi-clock"></i>
                                        <?php echo (new DateTime($a['check_in']))->format('h:i A'); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border fw-normal">
                                        <?php echo dt_diff_human($a['check_in'], now_utc()); ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <span class="d-inline-flex align-items-center gap-1 text-success fw-medium small">
                                        <span class="p-1 bg-success rounded-circle d-inline-block"></span>
                                        Online
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
     </div>
  </div>

  <!-- Recent Activity Card -->
  <div class="card border-0 shadow-sm overflow-hidden">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
        <div>
            <h2 class="h5 fw-bold mb-0">Recent Activity</h2>
            <p class="text-muted small mb-0">Latest attendance records from the team</p>
        </div>
        <a href="<?php echo url('admin/attendance.php'); ?>" class="btn btn-sm btn-outline-primary">View Full Report</a>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="bg-light">
            <tr>
              <th class="ps-4">User</th>
              <th>Date</th>
              <th>Session</th>
              <th class="text-end pe-4">Duration</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$recent): ?>
              <tr><td colspan="4" class="text-center text-muted py-5">No records found.</td></tr>
            <?php else: ?>
              <?php foreach ($recent as $r): ?>
                <tr>
                  <td class="ps-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm rounded-circle bg-secondary-subtle text-secondary d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 0.8rem;">
                            <?php echo strtoupper(substr($r['name'], 0, 1)); ?>
                        </div>
                        <span class="fw-medium text-dark"><?php echo e($r['name']); ?></span>
                    </div>
                  </td>
                  <td class="text-secondary"><?php echo e((new DateTime($r['date']))->format('M d, Y')); ?></td>
                  <td>
                    <div class="small">
                        <span class="text-success fw-medium"><?php echo e($r['check_in'] ? (new DateTime($r['check_in']))->format('H:i') : '-'); ?></span>
                        <span class="text-muted mx-1">&rarr;</span>
                        <span class="text-danger fw-medium"><?php echo e($r['check_out'] ? (new DateTime($r['check_out']))->format('H:i') : '-'); ?></span>
                    </div>
                  </td>
                  <td class="text-end pe-4 text-muted fw-medium">
                    <?php echo dt_diff_human($r['check_in'] ?? null, $r['check_out'] ?? null); ?>
                  </td>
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
