<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$error = '';
$message = '';

// Handle actions: create/update/toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf'] ?? null)) {
        $error = 'Invalid request (CSRF).';
    } else {
        $action = $_POST['action'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'user';
        $password = $_POST['password'] ?? '';
        $now = now_utc();

        if ($action === 'create') {
            if (!$name || !$email || !$password) {
                $error = 'Name, email, and password are required.';
            } else {
                try {
                    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, active, created_at, updated_at) VALUES (?,?,?,?,?,?,?)');
                    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, 1, $now, $now]);
                    $message = 'User created successfully.';
                } catch (Throwable $e) {
                    $error = 'Failed to create user: ' . e($e->getMessage());
                }
            }
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            if (!$id || !$name || !$email) {
                $error = 'Invalid input.';
            } else {
                try {
                    if ($password) {
                        $stmt = $pdo->prepare('UPDATE users SET name=?, email=?, role=?, password=?, updated_at=? WHERE id=?');
                        $stmt->execute([$name, $email, $role, password_hash($password, PASSWORD_DEFAULT), $now, $id]);
                    } else {
                        $stmt = $pdo->prepare('UPDATE users SET name=?, email=?, role=?, updated_at=? WHERE id=?');
                        $stmt->execute([$name, $email, $role, $now, $id]);
                    }
                    $message = 'User updated successfully.';
                } catch (Throwable $e) {
                    $error = 'Failed to update user: ' . e($e->getMessage());
                }
            }
        }
    }
}

if (($_GET['action'] ?? '') === 'toggle' && isset($_GET['id'])) {
    if (!validate_csrf($_GET['csrf'] ?? null)) {
        $error = 'Invalid request (CSRF).';
    } else {
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare('SELECT active FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $new = ((int)$row['active'] === 1) ? 0 : 1;
            $upd = $pdo->prepare('UPDATE users SET active = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$new, now_utc(), $id]);
            $message = 'User status updated.';
        }
    }
}

// Fetch data for page
$users = $pdo->query('SELECT * FROM `users` ORDER BY `role` DESC, `name` ASC')->fetchAll(PDO::FETCH_ASSOC);

$mode = 'list';
$editUser = null;
if (($_GET['action'] ?? '') === 'add') {
    $mode = 'add';
} elseif (($_GET['action'] ?? '') === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $editUser = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($editUser) { $mode = 'edit'; }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center mb-5">
    <div>
      <h1 class="h3 fw-bold mb-1">User Management</h1>
      <p class="text-muted mb-0">Administer system accounts and permissions.</p>
    </div>
    <?php if ($mode !== 'add' && $mode !== 'edit'): ?>
      <a href="?action=add" class="btn btn-primary d-flex align-items-center gap-2">
          <i class="bi bi-plus-lg"></i>
          <span>Add New User</span>
      </a>
    <?php endif; ?>
  </div>

  <?php if ($message): ?>
      <div class="alert alert-success d-flex align-items-center mb-4 border-0 shadow-sm rounded-3">
          <i class="bi bi-check-circle-fill me-2 fs-5"></i>
          <div><?php echo e($message); ?></div>
          <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
      </div>
  <?php endif; ?>
  
  <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-center mb-4 border-0 shadow-sm rounded-3">
          <i class="bi bi-exclamation-circle-fill me-2 fs-5"></i>
          <div><?php echo e($error); ?></div>
          <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
      </div>
  <?php endif; ?>

  <?php if ($mode === 'add' || $mode === 'edit'): ?>
    <?php $u = $editUser ?: ['id'=>'','name'=>'','email'=>'','role'=>'user']; ?>
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow border-0 rounded-4 overflow-hidden">
                <div class="card-header bg-white border-bottom pt-4 px-4 pb-3">
                    <h2 class="h5 fw-bold mb-0"><?php echo $mode === 'add' ? 'Create New User' : 'Edit User Details'; ?></h2>
                    <p class="text-muted small mb-0 mt-1">Fill in the information below to <?php echo $mode === 'add' ? 'create a new account' : 'update this profile'; ?>.</p>
                </div>
                <div class="card-body p-4">
                    <form method="post" class="row g-4" autocomplete="off">
                        <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
                        <input type="hidden" name="action" value="<?php echo $mode === 'add' ? 'create' : 'update'; ?>">
                        <?php if ($mode === 'edit'): ?>
                            <input type="hidden" name="id" value="<?php echo e($u['id']); ?>">
                        <?php endif; ?>
                        
                        <div class="col-md-6">
                            <label class="form-label" for="name">Full Name</label>
                            <input type="text" name="name" class="form-control" id="name" value="<?php echo e($u['name']); ?>" required placeholder="e.g. John Doe">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Email Address</label>
                            <input type="email" name="email" class="form-control" id="email" value="<?php echo e($u['email']); ?>" required placeholder="name@company.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="role">Role</label>
                            <select name="role" class="form-select" id="role">
                                <option value="user" <?php echo ($u['role'] ?? '') === 'user' ? 'selected' : ''; ?>>Employee</option>
                                <option value="admin" <?php echo ($u['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                             <label class="form-label" for="password"><?php echo $mode === 'add' ? 'Password' : 'New Password (optional)'; ?></label>
                             <input type="password" name="password" class="form-control" id="password" <?php echo $mode === 'add' ? 'required' : ''; ?> placeholder="Min 8 characters">
                        </div>
                        
                        <div class="col-12 d-flex gap-2 pt-2">
                            <button class="btn btn-primary px-4" type="submit">
                                <?php echo $mode === 'add' ? 'Create User' : 'Save Changes'; ?>
                            </button>
                            <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline-secondary px-4">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
  <?php else: ?>

  <div class="card border-0 shadow-sm overflow-hidden">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="bg-light">
            <tr>
              <th class="ps-4 py-3 text-secondary text-uppercase small fw-bold tracking-wider">User</th>
              <th class="py-3 text-secondary text-uppercase small fw-bold tracking-wider">Email</th>
              <th class="py-3 text-secondary text-uppercase small fw-bold tracking-wider">Role</th>
              <th class="py-3 text-secondary text-uppercase small fw-bold tracking-wider">Status</th>
              <th class="text-end pe-4 py-3 text-secondary text-uppercase small fw-bold tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td class="ps-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm rounded-circle bg-secondary-subtle text-secondary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <span class="fw-medium text-dark"><?php echo e($u['name']); ?></span>
                    </div>
                </td>
                <td class="text-secondary"><?php echo e($u['email']); ?></td>
                <td>
                    <?php if($u['role'] === 'admin'): ?>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">Admin</span>
                    <?php else: ?>
                        <span class="badge bg-gray-100 text-secondary border rounded-pill">Employee</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if((int)$u['active'] === 1): ?>
                         <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Active</span>
                    <?php else: ?>
                         <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill">Inactive</span>
                    <?php endif; ?>
                </td>
                <td class="text-end pe-4">
                    <div class="d-flex justify-content-end gap-2">
                        <a class="btn btn-icon btn-sm btn-outline-secondary border-0" href="?action=edit&id=<?php echo $u['id']; ?>" title="Edit User">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <?php if ((int)$u['id'] !== (int)current_user()['id']): ?>
                            <a class="btn btn-icon btn-sm border-0 <?php echo ((int)$u['active'] === 1) ? 'btn-outline-danger' : 'btn-outline-success'; ?>" href="?action=toggle&id=<?php echo $u['id']; ?>&csrf=<?php echo e(csrf_token()); ?>" title="<?php echo ((int)$u['active'] === 1) ? 'Deactivate' : 'Activate'; ?>">
                                <i class="bi <?php echo ((int)$u['active'] === 1) ? 'bi-ban' : 'bi-check-lg'; ?>"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
