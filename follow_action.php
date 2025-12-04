<?php
require_once "includes/db_functions.php";
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == 0) {
    echo json_encode(['error' => 'Гость не может подписываться']);
    exit;
}



$viewer = intval($_SESSION['user_id']);
$target = intval($_POST['target_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($target <= 0 || ($action !== "follow" && $action !== "unfollow")) {
    echo json_encode(["error" => "bad_request"]);
    exit;
}

if ($viewer === $target) {
    echo json_encode(["error" => "self"]);
    exit;
}

try {
    if ($action === "follow") {
        $stmt = $pdo->prepare("INSERT IGNORE INTO follows (follower_id, followee_id) VALUES (?, ?)");
        $stmt->execute([$viewer, $target]);
        $status = "followed";
    } else {
        $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND followee_id = ?");
        $stmt->execute([$viewer, $target]);
        $status = "unfollowed";
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE followee_id = ?");
    $stmt->execute([$target]);
    $followers_count = $stmt->fetchColumn();

    echo json_encode([
        "success" => true,
        "status" => $status,
        "followers_count" => $followers_count
    ]);

} catch (PDOException $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
