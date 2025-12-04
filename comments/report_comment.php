<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$comment_id = $_POST['comment_id'] ?? 0;
$reason = trim($_POST['reason'] ?? '');

if ($comment_id <= 0 || strlen($reason) < 10) {
    echo json_encode(['success' => false, 'error' => 'Некорректные данные']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, author_id FROM comments WHERE id = ?");
$stmt->execute([$comment_id]);
$comment = $stmt->fetch();

if (!$comment) {
    echo json_encode(['success' => false, 'error' => 'Комментарий не найден']);
    exit;
}

if ($comment['author_id'] == $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'error' => 'Нельзя жаловаться на свой комментарий']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM complaints WHERE sender_id = ? AND target_id = ? AND type = 'comment'");
$stmt->execute([$_SESSION['user_id'], $comment_id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Вы уже жаловались на этот комментарий']);
    exit;
}

$stmt = $pdo->prepare("
    INSERT INTO complaints (sender_id, target_id, type, reason, status) 
    VALUES (?, ?, 'comment', ?, 'open'
    )
");
$stmt->execute([$_SESSION['user_id'], $comment_id, $reason]);

echo json_encode(['success' => true]);