<?php
// Database connection and bootstrap (MySQL)
date_default_timezone_set('Asia/Kolkata');

// Ensure sessions are available for all includes
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cfg = require __DIR__ . '/../config.php';
$db = $cfg['db'] ?? [];
$host = $db['host'] ?? '127.0.0.1';
$port = (int)($db['port'] ?? 3306);
$dbname = $db['database'] ?? 'attendance';
$username = $db['username'] ?? 'root';
$password = $db['password'] ?? '';
$charset = $db['charset'] ?? 'utf8mb4';
$collation = $db['collation'] ?? 'utf8mb4_unicode_ci';
$autoCreate = (bool)($db['auto_create_database'] ?? true);

$dsnWithDb = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbname, $charset);
$dsnServer = sprintf('mysql:host=%s;port=%d;charset=%s', $host, $port, $charset);

try {
    $pdo = new PDO($dsnWithDb, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    if ($autoCreate) {
        try {
            $pdoTmp = new PDO($dsnServer, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $pdoTmp->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET {$charset} COLLATE {$collation}");
            $pdoTmp = null;
            $pdo = new PDO($dsnWithDb, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (Throwable $e2) {
            http_response_code(500);
            echo 'Database initialization failed: ' . htmlspecialchars($e2->getMessage());
            exit;
        }
    } else {
        http_response_code(500);
        echo 'Database connection failed: ' . htmlspecialchars($e->getMessage());
        exit;
    }
}

// Initialize tables if not present
function db_init(PDO $pdo): void {
    $pdo->exec("SET NAMES {$GLOBALS['charset']} COLLATE {$GLOBALS['collation']}");

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(190) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `role` ENUM("admin","user") NOT NULL DEFAULT "user",
            `active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `attendance` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `date` DATE NOT NULL,
            `check_in` DATETIME NULL,
            `check_out` DATETIME NULL,
            `note` VARCHAR(255) NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            UNIQUE KEY `uniq_user_date` (`user_id`, `date`),
            CONSTRAINT `fk_att_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    // Pauses table for break tracking
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `attendance_pauses` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `attendance_id` INT NOT NULL,
            `start_time` DATETIME NOT NULL,
            `end_time` DATETIME NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            INDEX `idx_attendance_id` (`attendance_id`),
            CONSTRAINT `fk_pause_att` FOREIGN KEY (`attendance_id`) REFERENCES `attendance`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    // Seed default admin if none exists
    $stmt = $pdo->query("SELECT COUNT(*) AS c FROM `users` WHERE `role` = 'admin'");
    $count = (int)($stmt->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
    if ($count === 0) {
        $now = gmdate('Y-m-d H:i:s');
        $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO `users` (`name`, `email`, `password`, `role`, `active`, `created_at`, `updated_at`) VALUES (?,?,?,?,?,?,?)');
        $ins->execute(['Administrator', 'admin@example.com', $passwordHash, 'admin', 1, $now, $now]);
    }

    // Leaves table
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `leaves` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `date` DATE NOT NULL,
            `reason` VARCHAR(255) NOT NULL,
            `status` ENUM("pending", "approved", "rejected") NOT NULL DEFAULT "pending",
            `admin_note` VARCHAR(255) NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            INDEX `idx_leave_user` (`user_id`),
            CONSTRAINT `fk_leave_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    // Login logs for system access audit
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `login_logs` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `login_time` DATETIME NOT NULL,
            `logout_time` DATETIME NULL,
            `ip_address` VARCHAR(45) NULL,
            INDEX `idx_log_user` (`user_id`),
            CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    // User faces (face-api.js descriptors stored as JSON)
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `user_faces` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL UNIQUE,
            `descriptors_json` LONGTEXT NOT NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            CONSTRAINT `fk_faces_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

db_init($pdo);

// Common helpers that need PDO
function find_user_by_email(PDO $pdo, string $email): ?array {
    $stmt = $pdo->prepare('SELECT * FROM `users` WHERE `email` = ? LIMIT 1');
    $stmt->execute([$email]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function find_user_by_id(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM `users` WHERE `id` = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}
