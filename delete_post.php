<?php
require_once __DIR__ . '/includes/db_functions.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_id'])) {
    $post_id = intval($_POST['post_id']);
    $user_id = $_SESSION['user_id'];

    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND author_id = ?");
    $stmt->execute([$post_id, $user_id]);
    $post = $stmt->fetch();

    if ($post) {
        $delete = $pdo->prepare("DELETE FROM posts WHERE id = ?");
        $delete->execute([$post_id]);
        header("Location: profile.php");
        exit;
    } else {
        echo "Ошибка: пост не найден или вы не автор.";
    }
} else {
    header("Location: profile.php");
    exit;
}
?>
