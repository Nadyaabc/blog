<?php
session_start();
require_once __DIR__ . '/includes/db_functions.php';

$search = trim($_GET['q'] ?? '');
$users = [];

if ($search !== '') {
    $stmt = $pdo->prepare("
    SELECT id, username, description, avatar_url 
    FROM users 
    WHERE username LIKE ? OR description LIKE ?
    LIMIT 50
");
    $stmt->execute(["%$search%", "%$search%"]);

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Результаты поиска</title>
    <link rel="stylesheet" href="css/search_result.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet">

</head>

<body>
    <?php include 'includes/header.php'; ?>
    <div class="main-container">
        <h1 class="page-title">Результаты поиска по "<?= htmlspecialchars($search) ?>"</h1>

        <?php if (empty($users)): ?>
            <p style="text-align:center;">Пользователи не найдены.</p>
        <?php else: ?>
            <div class="users-list">
                <?php foreach ($users as $user): ?>
                    <div class="user-card">
                        <img class="user-avatar"
                            src="<?= htmlspecialchars($user['avatar_url'] ?: '/itivp_kursach/uploads/avatars/default.png') ?>"
                            alt="<?= htmlspecialchars($user['username']) ?>">
                        <a href="profile.php?id=<?= $user['id'] ?>"
                            class="user-name"><?= htmlspecialchars($user['username']) ?></a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="javascript:history.back()" class="back-link">Назад</a>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>

</html>