<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_login();

$uid = (int)current_user()['id'];
$stmt = $pdo->prepare('SELECT descriptors_json FROM `user_faces` WHERE user_id = ? LIMIT 1');
$stmt->execute([$uid]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode([
    'hasProfile' => (bool)$row,
    'descriptors' => $row ? json_decode($row['descriptors_json'], true) : [],
]);
exit;

