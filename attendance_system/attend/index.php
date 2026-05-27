<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

// If already logged in, redirect to appropriate dashboard
if (is_logged_in()) {
    $role = current_user()['role'] ?? 'user';
    if ($role === 'admin') {
        header('Location: admin/dashboard.php');
        exit;
    } else {
        header('Location: user/dashboard.php');
        exit;
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = find_user_by_email($pdo, $email);
    if ($user && (int)$user['active'] === 1 && password_verify($password, $user['password'])) {
        login_user($user);
        if ($user['role'] === 'admin') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: user/dashboard.php');
        }
        exit;
    } else {
        $error = 'Invalid credentials or inactive account.';
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="row min-vh-100 g-0">
  <!-- Left Panel: Branding / Visual -->
  <div class="col-lg-5 d-none d-lg-flex bg-white flex-column justify-content-center align-items-center border-end order-2 order-lg-1 position-relative overflow-hidden">
    <div class="position-absolute top-0 start-0 w-100 h-100 bg-primary opacity-5" style="background-image: radial-gradient(#4f46e5 0.5px, transparent 0.5px); background-size: 20px 20px;"></div>
    <div class="position-relative z-1 text-center p-5">
        <div class="mb-4 d-inline-block p-4 bg-primary-subtle rounded-circle text-primary">
            <i class="bi bi-shield-lock" style="font-size: 3rem;"></i>
        </div>
        <h2 class="h2 fw-bold text-dark mb-3">Secure Attendance</h2>
        <p class="text-secondary lead mb-0">Streamline your workforce management with precise tracking and reporting.</p>
    </div>
  </div>

  <!-- Right Panel: Login Form -->
  <div class="col-lg-7 d-flex flex-column justify-content-center align-items-center bg-light order-1 order-lg-2">
    <div class="card border-0 shadow-lg" style="width: 100%; max-width: 420px; border-radius: 1.5rem;">
      <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="d-inline-flex bg-primary text-white p-2 rounded-3 mb-3">
                <i class="bi bi-qr-code fs-4"></i>
            </div>
            <h1 class="h3 fw-bold mb-1">Welcome back</h1>
            <p class="text-muted small">Please enter your details to sign in.</p>
        </div>

        <?php if ($error): ?>
          <div class="alert alert-danger d-flex align-items-center mb-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2 fs-5"></i>
            <div><?php echo htmlspecialchars($error); ?></div>
          </div>
        <?php endif; ?>

        <form method="post" novalidate>
          <div class="form-floating mb-3">
            <input type="email" class="form-control bg-light border-0" id="email" name="email" required placeholder="you@example.com">
            <label for="email">Email Address</label>
          </div>
          <div class="form-floating mb-4">
            <input type="password" class="form-control bg-light border-0" id="password" name="password" required placeholder="Password">
            <label for="password">Password</label>
          </div>
          <button class="btn btn-primary w-100 py-3 mb-4 fw-bold shadow-sm" type="submit">Sign In to Account</button>
          
          <div class="text-center">
            <p class="text-muted small mb-2">Default Admin Credentials:</p>
            <div class="d-inline-block bg-body-tertiary px-3 py-2 rounded-2 small text-secondary border">
                <code>admin@example.com</code> / <code>admin123</code>
            </div>
          </div>
        </form>
      </div>
      <div class="card-footer bg-white border-0 text-center py-3">
        <div class="d-flex justify-content-center gap-3">
            <a class="btn btn-link link-secondary btn-sm text-decoration-none" href="admin/dashboard.php">Admin Panel</a>
            <div class="vr opacity-25"></div>
            <a class="btn btn-link link-secondary btn-sm text-decoration-none" href="user/dashboard.php">Employee Hub</a>
        </div>
      </div>
    </div>
    
    <div class="mt-4 text-center">
        <a class="text-muted small text-decoration-none" href="README.md">
            <i class="bi bi-file-text me-1"></i> Documentation
        </a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
