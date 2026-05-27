<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf'] ?? null)) {
        $error = 'Invalid request (CSRF).';
    } else {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $note = trim($_POST['note'] ?? '');
        $status = '';
        
        if ($action === 'approve') $status = 'approved';
        if ($action === 'reject') $status = 'rejected';
        
        if ($id && $status) {
            try {
                $stmt = $pdo->prepare('UPDATE leaves SET status = ?, admin_note = ?, updated_at = ? WHERE id = ?');
                $stmt->execute([$status, $note, now_utc(), $id]);
                $message = 'Leave request ' . $status . '.';
            } catch (Throwable $e) {
                $error = 'Action failed: ' . e($e->getMessage());
            }
        }
    }
}

// Fetch all leaves with user info
$sql = 'SELECT l.*, u.name, u.email FROM leaves l JOIN users u ON u.id = l.user_id ORDER BY l.status = "pending" DESC, l.date DESC';
$leaves = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Leave Requests</h1>
            <p class="text-muted mb-0">Manage employee leave applications</p>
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

    <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4 py-3">Employee</th>
                            <th class="py-3">Date</th>
                            <th class="py-3">Reason</th>
                            <th class="py-3">Status</th>
                            <th class="pe-4 py-3 text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($leaves)): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No leave records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($leaves as $l): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-medium"><?php echo e($l['name']); ?></div>
                                        <div class="small text-muted"><?php echo e($l['email']); ?></div>
                                    </td>
                                    <td><?php echo e($l['date']); ?></td>
                                    <td>
                                        <div class="text-truncate" style="max-width: 200px;" title="<?php echo e($l['reason']); ?>">
                                            <?php echo e($l['reason']); ?>
                                        </div>
                                    </td>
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
                                    </td>
                                    <td class="pe-4 text-end">
                                        <?php if ($l['status'] === 'pending'): ?>
                                            <div class="d-flex justify-content-end gap-2">
                                                <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#actionModal" 
                                                    data-bs-id="<?php echo $l['id']; ?>" data-bs-action="approve" title="Approve">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#actionModal" 
                                                    data-bs-id="<?php echo $l['id']; ?>" data-bs-action="reject" title="Reject">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small">
                                                <i class="bi bi-<?php echo $l['status'] === 'approved' ? 'check-circle' : 'x-circle'; ?>"></i>
                                            </span>
                                        <?php endif; ?>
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

<!-- Action Modal -->
<div class="modal fade" id="actionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
            <h5 class="modal-title">Confirm Action</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="id" id="modalId">
            <input type="hidden" name="action" id="modalAction">
            <p id="modalText">Are you sure?</p>
            <div class="mb-3">
                <label for="adminNote" class="form-label">Admin Note (optional)</label>
                <textarea class="form-control" name="note" id="adminNote" rows="2"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary" id="modalBtn">Confirm</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const actionModal = document.getElementById('actionModal')
if (actionModal) {
  actionModal.addEventListener('show.bs.modal', event => {
    const button = event.relatedTarget
    const id = button.getAttribute('data-bs-id')
    const action = button.getAttribute('data-bs-action')
    
    document.getElementById('modalId').value = id
    document.getElementById('modalAction').value = action
    
    const textEl = document.getElementById('modalText')
    const btnEl = document.getElementById('modalBtn')
    
    if (action === 'approve') {
        textEl.textContent = 'Are you sure you want to approve this leave request?'
        btnEl.className = 'btn btn-success'
        btnEl.textContent = 'Approve'
    } else {
        textEl.textContent = 'Are you sure you want to reject this leave request?'
        btnEl.className = 'btn btn-danger'
        btnEl.textContent = 'Reject'
    }
  })
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
