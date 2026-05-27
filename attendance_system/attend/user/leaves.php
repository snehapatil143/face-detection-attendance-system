<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$user = current_user();
$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf'] ?? null)) {
        $error = 'Invalid request (CSRF).';
    } else {
        $date = $_POST['date'] ?? '';
        $reason = trim($_POST['reason'] ?? '');
        
        if (!$date || !$reason) {
            $error = 'Date and Reason are required.';
        } else {
            // Check for duplicate
            $stmt = $pdo->prepare('SELECT id FROM leaves WHERE user_id = ? AND date = ?');
            $stmt->execute([$user['id'], $date]);
            if ($stmt->fetch()) {
                $error = 'You have already applied for leave on this date.';
            } else {
                try {
                    $stmt = $pdo->prepare('INSERT INTO leaves (user_id, date, reason, status, created_at, updated_at) VALUES (?, ?, ?, "pending", ?, ?)');
                    $now = now_utc();
                    $stmt->execute([$user['id'], $date, $reason, $now, $now]);
                    $message = 'Leave application submitted successfully.';
                } catch (Throwable $e) {
                    $error = 'Failed to submit leave: ' . e($e->getMessage());
                }
            }
        }
    }
}

// Fetch my leaves
$stmt = $pdo->prepare('SELECT * FROM leaves WHERE user_id = ? ORDER BY date DESC');
$stmt->execute([$user['id']]);
$leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Apply for Leave</h1>
            <p class="text-muted mb-0">Submit leave requests and track status</p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo e($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo e($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-0">
                    <h2 class="h5 fw-bold mb-0">New Application</h2>
                </div>
                <div class="card-body p-4">
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
                        <div class="form-floating mb-3">
                            <input type="date" name="date" class="form-control" id="leaveDate" min="<?php echo today_local(); ?>" required>
                            <label for="leaveDate">Date</label>
                        </div>
                        <div class="form-floating mb-3">
                            <textarea name="reason" class="form-control" id="leaveReason" style="height: 100px" required placeholder="Reason"></textarea>
                            <label for="leaveReason">Reason</label>
                        </div>
                        <button class="btn btn-primary w-100 py-2" type="submit">Submit Request</button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
                <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-2">
                    <h2 class="h5 fw-bold mb-0">My Leave History</h2>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4 py-3">Date</th>
                                    <th class="py-3">Reason</th>
                                    <th class="py-3">Status</th>
                                    <th class="pe-4 py-3 text-end">Applied On</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($leaves)): ?>
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No leave records found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($leaves as $l): ?>
                                        <tr>
                                            <td class="ps-4 fw-medium"><?php echo e($l['date']); ?></td>
                                            <td><?php echo e($l['reason']); ?></td>
                                            <td>
                                                <?php 
                                                    $statusClass = match($l['status']) {
                                                        'approved' => 'success',
                                                        'rejected' => 'danger',
                                                        default => 'warning'
                                                    };
                                                ?>
                                                <span class="badge rounded-pill text-bg-<?php echo $statusClass; ?> bg-opacity-10 text-<?php echo $statusClass; ?> border border-<?php echo $statusClass; ?>-subtle text-capitalize">
                                                    <?php echo e($l['status']); ?>
                                                </span>
                                                <?php if($l['admin_note']): ?>
                                                    <div class="small text-muted fst-italic mt-1">Note: <?php echo e($l['admin_note']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="pe-4 text-end text-muted small"><?php echo explode(' ', $l['created_at'])[0]; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
