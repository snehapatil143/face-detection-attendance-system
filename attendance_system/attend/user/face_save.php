<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_login();

$uid = (int)current_user()['id'];

// Read JSON body
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$descriptors = $data['descriptors'] ?? [];
if (!is_array($descriptors) || count($descriptors) < 3) {
    http_response_code(400);
    echo 'Need at least 3 samples';
    exit;
}

$now = gmdate('Y-m-d H:i:s');
$json = json_encode($descriptors, JSON_UNESCAPED_SLASHES);

// Upsert
$stmt = $pdo->prepare('SELECT id FROM `user_faces` WHERE `user_id` = ?');
$stmt->execute([$uid]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);
if ($existing) {
    $upd = $pdo->prepare('UPDATE `user_faces` SET `descriptors_json` = ?, `updated_at` = ? WHERE `user_id` = ?');
    $upd->execute([$json, $now, $uid]);
} else {
    $ins = $pdo->prepare('INSERT INTO `user_faces` (`user_id`, `descriptors_json`, `created_at`, `updated_at`) VALUES (?,?,?,?)');
    $ins->execute([$uid, $json, $now, $now]);
}

http_response_code(200);
echo 'OK';
exit;

