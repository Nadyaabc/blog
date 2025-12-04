<?php
session_start();
require_once __DIR__ . '/includes/db_functions.php';
$viewer_id = $_SESSION['user_id'] ?? 0;  
$is_guest = $viewer_id === 0;
$user_id = $_GET['id'] ?? $viewer_id;
$limit = 10;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;
$tab = $_GET['tab'] ?? 'recommended';
function getRecommended($pdo, $user_id, $offset, $limit, $viewer_id) {
    $sql = "
        SELECT p.*, u.username, u.avatar_url,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS likes_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comments_count,
               " . ($viewer_id ? "EXISTS(SELECT 1 FROM likes WHERE user_id=? AND post_id=p.id) AS is_liked" : "0 AS is_liked") . "
        FROM posts p
        JOIN users u ON u.id = p.author_id
        WHERE p.author_id <> ? AND hidden=0
        ORDER BY likes_count DESC, p.created_at DESC
        LIMIT $offset, $limit
    ";
    $stmt = $pdo->prepare($sql);
    if ($viewer_id) {
        $stmt->execute([$viewer_id, $user_id]);
    } else {
        $stmt->execute([$user_id]);
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getFollowing($pdo, $user_id, $offset, $limit, $viewer_id) {
    if ($viewer_id === 0) return [];

    $sql = "
        SELECT p.*, u.username, u.avatar_url,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS likes_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comments_count,
               EXISTS(SELECT 1 FROM likes WHERE user_id=? AND post_id=p.id) AS is_liked
        FROM posts p
        JOIN follows f ON f.followee_id = p.author_id
        JOIN users u ON u.id = p.author_id
        WHERE f.follower_id = ?
        ORDER BY p.created_at DESC
        LIMIT $offset, $limit
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$viewer_id, $viewer_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($tab === 'following') {
    $posts = getFollowing($pdo, $user_id, $offset, $limit, $viewer_id);
} else {
    $posts = getRecommended($pdo, $user_id, $offset, $limit, $viewer_id);
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Главная</title>
    <link rel="stylesheet" href="css/home.css">
</head>
<body>

<?php include 'includes/header.php'; ?>
<main class="feed-container">
    <div class="tabs">
        <a href="?tab=recommended" class="tab <?= $tab === 'recommended' ? 'active' : '' ?>">Рекомендуемое</a>
        <a href="?tab=following" class="tab <?= $tab === 'following' ? 'active' : '' ?>">Подписки</a>
    </div>
    <div class="posts-list">
        <?php if (!empty($posts)): ?>
            <?php foreach ($posts as $post): ?>
                <?php $is_owner = false;?>
                <?php include __DIR__ . '/includes/post_card.php'; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="no-posts">Постов пока нет.</p>
        <?php endif; ?>
    </div>
</main>
<script>
  window.isAdmin = <?= ($_SESSION['role'] ?? '') === 'admin' ? 'true' : 'false' ?>;
</script>
<script src="js/comments.js"></script>
<?php if (!$is_guest):?>
<script>
    document.querySelectorAll('.like-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const postId = this.dataset.postId;

            fetch("like_post.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "post_id=" + postId
            })
            .then(response => {
                if (!response.ok) throw new Error("Network error");
                return response.json();
            })
            .then(data => {
                if (data.error) { alert("Ошибка: " + data.error); return; }

                const countLink = btn.nextElementSibling.querySelector('a');
                if (countLink) countLink.textContent = data.count;

                if (data.status === "liked") {
                    btn.classList.add("liked");
                } else {
                    btn.classList.remove("liked");
                }
            })
            .catch(err => { console.error("Like error:", err); alert("Ошибка сети"); });
        });
    });
</script>
<?php endif;?>
<?php include 'includes/footer.php'; ?>
</body>
</html>
