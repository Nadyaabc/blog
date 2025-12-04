<?php
require_once __DIR__ . '/../config/db.php';
function getUser($user_id)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_found = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $user_found['username'];
}