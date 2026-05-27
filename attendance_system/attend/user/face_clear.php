<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$uid = (int)current_user()['id'];
$pdo->prepare('DELETE FROM `user_faces` WHERE `user_id` = ?')->execute([$uid]);
redirect(url('user/face_enroll.php'));

