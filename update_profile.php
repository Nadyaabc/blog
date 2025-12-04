<?php
require_once __DIR__ . '/includes/db_functions.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$current_user = getUserById($user_id);

if (!$current_user) {
    die("Пользователь не найден");
}

if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['flash_error'] = "Неверный CSRF-токен.";
    header("Location: edit_page.php");
    exit;
}

$username = trim($_POST['username']);
$email = trim($_POST['email']);
$description = trim($_POST['description'] ?? '');
$remove_avatar = isset($_POST['remove_avatar']);

$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$new_password_confirm = $_POST['new_password_confirm'] ?? '';

$db = $pdo; 
$stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
$stmt->execute([$username, $user_id]);
if ($stmt->fetch()) {
    $_SESSION['flash_error'] = "Пользователь с таким именем уже существует.";
    header("Location: edit_page.php");
    exit;
}

$stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$stmt->execute([$email, $user_id]);
if ($stmt->fetch()) {
    $_SESSION['flash_error'] = "Этот email уже используется.";
    header("Location: edit_page.php");
    exit;
}


$avatar_path = $current_user['avatar_url']; 
$upload_dir = __DIR__ . "/uploads/avatars/";

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($remove_avatar) {
    if ($avatar_path !== "/itivp_kursach/uploads/avatars/default.png") {
        $file_to_delete = __DIR__ . $avatar_path;
        if (file_exists($file_to_delete)) {
            unlink($file_to_delete);
        }
    }

    $avatar_path = "/itivp_kursach/uploads/avatars/default.png";
}
if (!empty($_FILES['avatar']['name'])) {

    $file = $_FILES['avatar'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    if (!in_array($file['type'], $allowed_types)) {
        $_SESSION['flash_error'] = "Можно загружать только изображения.";
        header("Location: edit_page.php");
        exit;
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_filename = "avatar_{$user_id}_" . time() . ".$ext";

    $target_path = $upload_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {

        if ($avatar_path !== "/itivp_kursach/uploads/avatars/default.png") {
            $old = __DIR__ . $avatar_path;
            if (file_exists($old)) unlink($old);
        }

        $avatar_path = "/itivp_kursach/uploads/avatars/" . $new_filename;
    }
}
if (!empty($current_password) || !empty($new_password) || !empty($new_password_confirm)) {

    if (!password_verify($current_password, $current_user['password'])) {
        $_SESSION['flash_error'] = "Текущий пароль неверный.";
        header("Location: edit_page.php");
        exit;
    }

    if (strlen($new_password) < 8) {
        $_SESSION['flash_error'] = "Новый пароль должен быть минимум 8 символов.";
        header("Location: edit_page.php");
        exit;
    }

    if ($new_password !== $new_password_confirm) {
        $_SESSION['flash_error'] = "Новый пароль и подтверждение не совпадают.";
        header("Location: edit_page.php");
        exit;
    }

    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hashed_password, $user_id]);
}

$stmt = $db->prepare("
    UPDATE users 
    SET username = ?, email = ?, description = ?, avatar_url = ? 
    WHERE id = ?
");

$stmt->execute([
    $username,
    $email,
    $description,
    $avatar_path,
    $user_id
]);

$_SESSION['flash_success'] = "Профиль успешно обновлён!";
header("Location: edit_page.php");
exit;
