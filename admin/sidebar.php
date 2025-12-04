<?php $current = $_GET['page'] ?? 'dashboard'; ?>

<aside class="admin-sidebar">
    <a href="index.php?page=dashboard" class="<?= $current=='dashboard'?'active':'' ?>">Статистика</a>
    <a href="index.php?page=users" class="<?= $current=='users'?'active':'' ?>">Пользователи</a>
    <a href="index.php?page=posts" class="<?= $current=='posts'?'active':'' ?>">Посты</a>
    <a href="index.php?page=comments" class="<?= $current=='comments'?'active':'' ?>">Комментарии</a>
    <a href="index.php?page=complaints" class="<?= $current=='complaints'?'active':'' ?>">Жалобы</a>
    <a href="index.php?page=bans" class="<?= $current=='bans'?'active':'' ?>">Блокировки</a>
</aside>
