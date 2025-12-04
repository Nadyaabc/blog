<?php
require_once __DIR__ .'/../includes/db_functions.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "error" => "not_logged_in"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['comment_id'])) {
    echo json_encode(["success" => false, "error" => "invalid_request"]);
    exit;
}

$comment_id = intval($_POST['comment_id']);
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT author_id, post_id FROM comments WHERE id = ?");
$stmt->execute([$comment_id]);
$comment = $stmt->fetch();

if (!$comment || $comment['author_id'] != $user_id) {
    echo json_encode(["success" => false, "error" => "not_owner"]);
    exit;
}

$pdo->prepare("DELETE FROM comments WHERE id = ?")->execute([$comment_id]);


echo json_encode(["success" => true]);