<?php
require_once __DIR__ . '/../config/db.php';

function getUserById($user_id) {
    global $pdo;

    $stmt = $pdo->prepare("SELECT id, username, avatar_url,  email, banned as is_banned,password, description AS bio FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) return null;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE author_id = ?");
    $stmt->execute([$user_id]);
    $user['posts_count'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE followee_id = ?");
    $stmt->execute([$user_id]);
    $user['followers'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
    $stmt->execute([$user_id]);
    $user['following'] = $stmt->fetchColumn();

    return $user;
}