<?php
require "../../config/db.php";
session_start();
$action = $_GET['action'] ?? null;

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo "Нет прав";
    exit;
}

if ($action === "ban") {
    $id = (int)$_POST['id'];
    $reason = trim($_POST['reason'] ?? "Без причины");
    $until = !empty($_POST['until']) ? $_POST['until'] : null;
    $adminId = $_SESSION['user_id'];

    if ($id <= 0) {
        echo "error";
        exit;
    }

    try {
        $pdo->beginTransaction();

        $sql = "INSERT INTO bans (user_id, admin_id, reason, until, created_at) 
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                    admin_id = VALUES(admin_id),
                    reason = VALUES(reason),
                    until = VALUES(until),
                    created_at = NOW()";
        $pdo->prepare($sql)->execute([$id, $adminId, $reason, $until]);

        $pdo->prepare("UPDATE users SET banned = 1 WHERE id = ?")->execute([$id]);

        $pdo->prepare("UPDATE posts SET hidden = 1 WHERE author_id = ?")->execute([$id]);

        $pdo->prepare("UPDATE comments SET hidden = 1 WHERE author_id = ?")->execute([$id]);

        $pdo->commit();
        echo "ok";
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Ban error: " . $e->getMessage());
        echo "error";
    }
    exit;
}

if ($action === "unban") {
    $id = (int)$_POST['id'];

    if ($id <= 0) {
        echo "error";
        exit;
    }

    try {
        $pdo->beginTransaction();

        $pdo->prepare("UPDATE users SET banned = 0 WHERE id = ?")->execute([$id]);

        $pdo->prepare("DELETE FROM bans WHERE user_id = ?")->execute([$id]);

        $pdo->prepare("UPDATE posts SET hidden = 0 WHERE author_id = ?")->execute([$id]);

        $pdo->prepare("UPDATE comments SET hidden = 0 WHERE author_id = ?")->execute([$id]);

        $pdo->commit();
        echo "ok";
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Unban error: " . $e->getMessage());
        echo "error";
    }
    exit;
}