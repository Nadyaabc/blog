<?php
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Нет доступа']);
    exit;
}

require_once '../config/db.php'; 

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    echo json_encode(['success' => false, 'error' => 'Неверный запрос']);
    exit;
}

$id = (int)$_POST['id'];

try {
    $stmt = $pdo->prepare("UPDATE complaints SET status = 'closed' WHERE id = ? AND status = 'open'");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Жалоба не найдена или уже закрыта']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Ошибка БД']);
}
?>