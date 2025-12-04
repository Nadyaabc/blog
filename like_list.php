<?php
session_start();

require_once __DIR__ . '/includes/db_functions.php';

$post_id = (int) ($_GET['post_id'] ?? 0);
if ($post_id <= 0) {
    die("Неверный пост");
}

$db = $pdo;

$stmt = $db->prepare("
    SELECT users.id, users.username, users.avatar_url 
    FROM likes 
    JOIN users ON likes.user_id = users.id
    WHERE likes.post_id = ?
");
$stmt->execute([$post_id]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Лайкнули</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/follow_list.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet">

    <style>
        .like-user {
            display: flex;
            gap: 10px;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .like-user img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
        }
    </style>
</head>

<body>

    <?php include 'includes/header.php'; ?>
    <div class="main-container">
        <h2 class="page-title">Пользователи, лайкнувшие пост</h2>
        <div class="users-list">
            <?php if (empty($users)): ?>
                <p>Пост пока никто не лайкнул</p>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                    <div class="user-card">
                        <img src="<?= htmlspecialchars($u['avatar_url'] ?: '/itivp_kursach/uploads/avatars/default.png') ?>"
                            class="user-avatar" alt="avatar">

                        <a class="user-name" href="profile.php?id=<?= $u['id'] ?>">
                            <?= htmlspecialchars($u['username']) ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <a href="javascript:history.back()" class="back-link">Назад</a>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>

</html>