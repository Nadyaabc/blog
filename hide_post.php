<?php
session_start();
require_once 'includes/db_functions.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Нет прав']);
    exit;
}

$post_id = intval($_POST['post_id'] ?? 0);
$action = $_POST['action'] ?? 'hide';

if ($post_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Неверный ID']);
    exit;
}

$hidden = ($action === 'hide') ? 1 : 0;

$stmt = $pdo->prepare("UPDATE posts SET hidden = ? WHERE id = ?");
$stmt->execute([$hidden, $post_id]);

echo json_encode(['success' => true]);
?>