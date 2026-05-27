<?php
// Authentication helpers
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';

function is_logged_in(): bool {
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

function current_user(): array {
    return $_SESSION['user'] ?? [];
}

function login_user(array $user): void {
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'active' => (int)$user['active'],
    ];

    // Log login
    global $pdo;
    if ($pdo) {
        try {
            $stmt = $pdo->prepare('INSERT INTO login_logs (user_id, login_time, ip_address) VALUES (?, ?, ?)');
            $stmt->execute([$user['id'], now_utc(), $_SERVER['REMOTE_ADDR'] ?? null]);
            $_SESSION['login_log_id'] = $pdo->lastInsertId();
        } catch (Throwable $e) {
            // silent fail
        }
    }
}

function logout_user(): void {
    // Log logout
    global $pdo;
    if ($pdo && !empty($_SESSION['login_log_id'])) {
        try {
            $stmt = $pdo->prepare('UPDATE login_logs SET logout_time = ? WHERE id = ?');
            $stmt->execute([now_utc(), $_SESSION['login_log_id']]);
        } catch (Throwable $e) {
            // silent fail
        }
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . url('index.php'));
        exit;
    }
}

function require_admin(): void {
    require_login();
    $user = current_user();
    if (($user['role'] ?? 'user') !== 'admin') {
        http_response_code(403);
        echo 'Forbidden: Admins only.';
        exit;
    }
}

// CSRF token simple helper
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf(?string $token): bool {
    return $token && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

