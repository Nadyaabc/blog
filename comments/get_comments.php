<?php
require_once __DIR__ . '/../includes/db_functions.php';

$post_id = (int)($_GET['post_id'] ?? 0);
$db = $pdo;

$stmt = $db->prepare("
    SELECT comments.*, users.username, users.avatar_url
    FROM comments 
    JOIN users ON users.id = comments.author_id
    WHERE comments.post_id = ?
    ORDER BY comments.created_at ASC
");
$stmt->execute([$post_id]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($comments);
