<?php
require_once __DIR__ .'/../includes/db_functions.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "error" => "not_logged_in"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['comment_id']) || !isset($_POST['text'])) {
    echo json_encode(["success" => false, "error" => "invalid_request"]);
    exit;
}

$comment_id = intval($_POST['comment_id']);
$text = trim($_POST['text']);
$user_id = $_SESSION['user_id'];

if ($text === "") {
    echo json_encode(["success" => false, "error" => "empty_text"]);
    exit;
}

$stmt = $pdo->prepare("SELECT author_id FROM comments WHERE id = ?");
$stmt->execute([$comment_id]);
$comment = $stmt->fetch();

if (!$comment || $comment['author_id'] != $user_id) {
    echo json_encode(["success" => false, "error" => "not_owner"]);
    exit;
}

$pdo->prepare("UPDATE comments SET content = ? WHERE id = ?")
    ->execute([$text, $comment_id]);

echo json_encode(["success" => true]);
error_log("Trying to edit comment_id=$comment_id, user_id=$user_id");
error_log("Comment author_id: " . $comment['author_id']);