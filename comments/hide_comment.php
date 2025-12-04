<?php
session_start();
require_once '../includes/db_functions.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Нет прав']);
    exit;
}

$comment_id = intval($_POST['comment_id'] ?? 0);
$action = $_POST['action'] ?? 'hide';

if ($comment_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Неверный ID']);
    exit;
}

$hidden = ($action === 'hide') ? 1 : 0;

$stmt = $pdo->prepare("UPDATE comments SET hidden = ? WHERE id = ?");
$stmt->execute([$hidden, $comment_id]);

echo json_encode(['success' => true]);
?>