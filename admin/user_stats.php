<?php
$id = intval($_GET['id']);

$user = $pdo->prepare("SELECT * FROM users WHERE id=?");
$user->execute([$id]);
$user = $user->fetch(PDO::FETCH_ASSOC);

$posts = $pdo->query("SELECT COUNT(*) FROM posts WHERE author_id=$id")->fetchColumn();
$comments = $pdo->query("SELECT COUNT(*) FROM comments WHERE author_id=$id")->fetchColumn();
$likes = $pdo->query("SELECT COUNT(*) FROM likes WHERE user_id=$id")->fetchColumn();
?>

<h2>Статистика пользователя</h2>

<div class="stats-grid">
    <div class="stat">Логин: <b><?= htmlspecialchars($user['username']) ?></b></div>
    <div class="stat">Постов: <b><?= $posts ?></b></div>
    <div class="stat">Комментариев: <b><?= $comments ?></b></div>
    <div class="stat">Лайков поставил: <b><?= $likes ?></b></div>
</div>

<a href="index.php?page=users" class="back-link">← Назад к пользователям</a>
