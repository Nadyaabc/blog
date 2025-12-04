<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}
$target_id = $_POST['target_id'] ?? 0;
$reason = trim($_POST['reason'] ?? '');

if ($target_id == $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'error' => 'Нельзя жаловаться на себя']);
    exit;
}
$stmt = $pdo->prepare("INSERT INTO complaints (sender_id, target_id, type, reason, status) VALUES (?, ?, 'user', ?, 'open')");
$stmt->execute([$_SESSION['user_id'], $target_id, $reason]);

echo json_encode(['success' => true]);