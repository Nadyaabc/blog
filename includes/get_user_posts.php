<?php
if (!isset($pdo)) {
    throw new Exception("PDO соединение не найдено.");
}

if (!isset($user['id'])) {
    $posts = [];
    $total_pages = 1;
    $page = 1;
    return;
}

$posts_per_page = 5;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $posts_per_page;

$sql = "
    SELECT 
        p.id,
        p.header,
        p.content,
        p.created_at,
        p.edited_at,
        p.media_url,
        p.media_type,
        p.hidden,
        p.author_id,
        u.username,
        u.avatar_url,
        COUNT(DISTINCT l.user_id) AS likes_count,
        COUNT(DISTINCT c.id) AS comments_count,
        (
    SELECT COUNT(*) 
    FROM likes 
    WHERE likes.post_id = p.id AND likes.user_id = :current_user
) AS is_liked

    FROM posts p
    LEFT JOIN users u ON p.author_id = u.id
    LEFT JOIN likes l ON p.id = l.post_id
    LEFT JOIN comments c ON p.id = c.post_id AND c.hidden = 0
    WHERE p.author_id = :user_id AND p.hidden = 0
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

$currentUserId = $_SESSION['user_id'] ?? 0;
$stmt->bindValue(':current_user', $currentUserId, PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $posts_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$count_sql = "SELECT COUNT(*) FROM posts WHERE author_id = :user_id AND hidden = '0'";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
$count_stmt->execute();
$total_posts = $count_stmt->fetchColumn();

$total_pages = max(1, ceil($total_posts / $posts_per_page));