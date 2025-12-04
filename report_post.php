<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$post_id = $_POST['post_id'] ?? 0;
$reason = trim($_POST['reason'] ?? '');

if ($post_id <= 0 || strlen($reason) < 10) {
    echo json_encode(['success' => false, 'error' => 'Некорректные данные']);
    exit;
}

$stmt = $pdo->prepare("SELECT author_id FROM posts WHERE id = ?");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post || $post['author_id'] == $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'error' => 'Нельзя жаловаться на свой пост']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM complaints WHERE sender_id = ? AND target_id = ? AND type = 'post'");
$stmt->execute([$_SESSION['user_id'], $post_id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Вы уже жаловались']);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO complaints (sender_id, target_id, type, reason, status) VALUES (?, ?, 'post', ?, 'open')");
$stmt->execute([$_SESSION['user_id'], $post_id, $reason]);

echo json_encode(['success' => true]);