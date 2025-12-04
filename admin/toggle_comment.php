<?php
header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Нет доступа']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['id'])) {
    echo json_encode(['success' => false, 'error' => 'Неверный запрос']);
    exit;
}

require_once '../config/db.php'; 

$id = (int)$_POST['id'];

try {
    $stmt = $pdo->prepare("SELECT hidden FROM comments WHERE id = ?");
    $stmt->execute([$id]);
    $comment = $stmt->fetch();

    if (!$comment) {
        echo json_encode(['success' => false, 'error' => 'Комментарий не найден']);
        exit;
    }

    $newHidden = $comment['hidden'] ? 0 : 1;

    $stmt = $pdo->prepare("UPDATE comments SET hidden = ? WHERE id = ?");
    $stmt->execute([$newHidden, $id]);

    echo json_encode([
        'success' => true,
        'hidden'  => $newHidden
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Ошибка БД']);
}
?>