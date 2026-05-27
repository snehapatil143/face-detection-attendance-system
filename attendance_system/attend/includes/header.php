<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
$user = current_user();
?>
<!doctype html>
<html lang="en" data-bs-theme="light">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Attendance</title>
    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo url('assets/app.css'); ?>">
  </head>
  <body>
    <nav class="navbar navbar-expand-lg sticky-top">
      <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?php echo url('index.php'); ?>">
          <div class="bg-primary text-white rounded p-1 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
            <i class="bi bi-qr-code" style="font-size: 1rem;"></i>
          </div>
          <span class="fw-bold">Attendance</span>
        </a>
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarsExample">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarsExample">
          <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
            <?php if (is_logged_in()): ?>
              <?php if (($user['role'] ?? 'user') === 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="<?php echo url('admin/dashboard.php'); ?>">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo url('admin/users.php'); ?>">Users</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo url('admin/attendance.php'); ?>">Reports</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo url('admin/leaves.php'); ?>">Leaves</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo url('admin/monthly.php'); ?>">Monthly</a></li>
              <?php else: ?>
                <li class="nav-item"><a class="nav-link" href="<?php echo url('user/dashboard.php'); ?>">Overview</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo url('user/leaves.php'); ?>">Leaves</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo url('user/monthly.php'); ?>">Calendar</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo url('user/face_enroll.php'); ?>">Settings</a></li>
              <?php endif; ?>
            <?php endif; ?>
          </ul>
          <div class="d-flex align-items-center gap-3">
            <button id="themeToggle" class="btn btn-link link-secondary p-0 border-0" title="Toggle theme"><i class="bi bi-moon fs-5"></i></button>
            <?php if (is_logged_in()): ?>
              <div class="vr h-50 my-auto text-secondary opacity-25"></div>
              <div class="dropdown">
                  <a href="#" class="d-flex align-items-center link-body-emphasis text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="fw-medium text-sm me-1"><?php echo e($user['name'] ?? 'User'); ?></span>
                  </a>
                  <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-3 mt-2">
                    <li><a class="dropdown-item small" href="<?php echo url('logout.php'); ?>"><i class="bi bi-box-arrow-right me-2 opacity-50"></i>Sign out</a></li>
                  </ul>
              </div>
            <?php else: ?>
              <a class="btn btn-primary px-4" href="<?php echo url('index.php'); ?>">Sign In</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </nav>
    <?php if (is_logged_in() && ($user['role'] ?? 'user') === 'user'): ?>
      <?php $uri = $_SERVER['REQUEST_URI'] ?? ''; ?>
      <nav class="app-bottom-nav d-lg-none">
        <div class="container">
          <div class="d-flex justify-content-between">
            <a class="nav-link <?php echo (strpos($uri,'/user/dashboard.php')!==false) ? 'active' : ''; ?>" href="<?php echo url('user/dashboard.php'); ?>"><i class="bi bi-house-door"></i><span>Home</span></a>
            <a class="nav-link <?php echo (strpos($uri,'/user/monthly.php')!==false) ? 'active' : ''; ?>" href="<?php echo url('user/monthly.php'); ?>"><i class="bi bi-calendar3"></i><span>Monthly</span></a>
            <a class="nav-link <?php echo (strpos($uri,'/user/face_enroll.php')!==false) ? 'active' : ''; ?>" href="<?php echo url('user/face_enroll.php'); ?>"><i class="bi bi-camera"></i><span>Face</span></a>
          </div>
        </div>
      </nav>
    <?php endif; ?>
    <main style="padding-bottom: 64px;">
