<?php
$users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$posts = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$comments = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$likes = $pdo->query("SELECT COUNT(*) FROM likes")->fetchColumn();
$complaints = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='open'")->fetchColumn();
?>

<h2>Статистика</h2>
<div class="stats-grid">
    <div class="stat">Пользователи: <b><?= $users ?></b></div>
    <div class="stat">Посты: <b><?= $posts ?></b></div>
    <div class="stat">Комментарии: <b><?= $comments ?></b></div>
    <div class="stat">Лайки: <b><?= $likes ?></b></div>
    <div class="stat">Жалобы: <b><?= $complaints ?></b></div>
</div>
