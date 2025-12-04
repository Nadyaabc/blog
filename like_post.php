<?php
require_once __DIR__ . '/includes/db_functions.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(["error" => "Необходимо авторизоваться"]);
    exit;
}

$user_id = $_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);

if ($post_id <= 0) {
    echo json_encode(["error" => "Произошла ошибка"]);
    exit;
}

$db = $pdo;

$stmt = $db->prepare("SELECT 1 FROM likes WHERE user_id = ? AND post_id = ?");
$stmt->execute([$user_id, $post_id]);
$liked = $stmt->fetch();

if ($liked) {
    $stmt = $db->prepare("DELETE FROM likes WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$user_id, $post_id]);
    $action = "unliked";
} else {
    $stmt = $db->prepare("INSERT INTO likes(user_id, post_id) VALUES(?, ?)");
    $stmt->execute([$user_id, $post_id]);
    $action = "liked";
}

$stmt = $db->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
$stmt->execute([$post_id]);
$count = $stmt->fetchColumn();

echo json_encode(["status" => $action, "count" => $count]);
?>
