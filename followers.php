<?php
require_once "includes/db_functions.php";
session_start();

if (!isset($pdo)) {
    throw new Exception("PDO соединение не найдено.");
}

$viewer = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : $viewer;

$sql = "
    SELECT 
        u.id, u.username, u.avatar_url,
        EXISTS(
            SELECT 1 FROM follows f2 
            WHERE f2.follower_id = :viewer AND f2.followee_id = u.id
        ) AS i_follow
    FROM follows f
    JOIN users u ON f.follower_id = u.id
    WHERE f.followee_id = :uid
    ORDER BY u.username ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':viewer' => $viewer,
    ':uid' => $user_id
]);

$followers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<link rel="stylesheet" href="css/follow_list.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet">

<?php include 'includes/header.php'; ?>
<div class="main-container">
    <h2 class="page-title">Подписчики</h2>

    <div class="users-list">
        <?php if (empty($followers)): ?>
            <p class="empty-text">У пользователя пока нет подписчиков.</p>
        <?php else: ?>
            <?php foreach ($followers as $u): ?>
                <div class="user-card">
                    <img src="<?= htmlspecialchars($u['avatar_url'] ?: '/itivp_kursach/uploads/avatars/default.png') ?>"
                        class="user-avatar" alt="avatar">

                    <a class="user-name" href="profile.php?id=<?= $u['id'] ?>">
                        <?= htmlspecialchars($u['username']) ?>
                    </a>

                    <?php if ($viewer && $viewer != $u['id']): ?>
                        <button class="follow-btn <?= $u['i_follow'] ? 'unfollow' : 'follow' ?>" 
                                data-id="<?= $u['id'] ?>">
                            <?= $u['i_follow'] ? "Отписаться" : "Подписаться" ?>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener("click", async e => {
            if (!e.target.classList.contains("follow-btn")) return;

            const btn = e.target;
            const id = btn.dataset.id;
            const action = btn.classList.contains("unfollow") ? "unfollow" : "follow";

            const form = new FormData();
            form.append("target_id", id);
            form.append("action", action);

            const resp = await fetch("follow_action.php", {
                method: "POST",
                body: form
            });

            const data = await resp.json();

            if (data.status === "followed") {
                btn.textContent = "Отписаться";
                btn.classList.remove("follow");
                btn.classList.add("unfollow");
            }
            else if (data.status === "unfollowed") {
                btn.textContent = "Подписаться";
                btn.classList.remove("unfollow");
                btn.classList.add("follow");
            }
            else {
                alert("Ошибка: " + (data.error || "Неизвестная"));
            }
        });
    </script>

    <a href="javascript:history.back()" class="back-link">Назад</a>
</div>
<?php include 'includes/footer.php'; ?>
