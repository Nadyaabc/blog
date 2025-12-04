<?php

require_once __DIR__ . '/../includes/db_functions.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == 0) {
    echo json_encode(['error' => 'Гость не может оставлять комментарии']);
    exit;
}

$post_id = $_POST['post_id'] ?? null;
$text = trim($_POST['text'] ?? '');
$parent_id = $_POST['parent_id'] ?? null; 

if (!$post_id || !$text) {
    echo json_encode(["success" => false, "error" => "invalid_data"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO comments (post_id, parent_id, author_id, content)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $post_id,
        $parent_id ? $parent_id : null,
        $_SESSION['user_id'],
        $text
    ]);

    $comment_id = $pdo->lastInsertId();

    $stmt = $pdo->prepare("
        SELECT c.*, u.username, u.avatar_url,
               CASE WHEN c.author_id = ? THEN 1 ELSE 0 END AS is_owner
        FROM comments c
        JOIN users u ON u.id = c.author_id
        WHERE c.id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $comment_id]);
    $new_comment = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "comment" => $new_comment
    ]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => "db_error"]);
}
