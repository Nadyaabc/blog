<?php
require_once __DIR__ . '/../includes/db_functions.php';
session_start();

header("Content-Type: application/json");

if (!isset($_GET['post_id'])) {
    echo json_encode(["success" => false, "error" => "no_post_id"]);
    exit;
}

$post_id = intval($_GET['post_id']);
$viewer = $_SESSION['user_id'] ?? 0;
$stmt = $pdo->prepare("
    SELECT  c.id, 
            c.content, 
            c.author_id, 
            c.parent_id,
            c.hidden,
            u.username, 
            u.avatar_url,
            c.created_at,
        CASE WHEN c.author_id = :viewer THEN 1 ELSE 0 END AS is_owner
    FROM comments c
    JOIN users u ON u.id = c.author_id
    WHERE c.post_id = :post_id
    ORDER BY c.created_at ASC
");

$stmt->execute([
    ':post_id' => $post_id,
    ':viewer' => $viewer

]);

$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(["success" => true, "comments" => $comments]);
