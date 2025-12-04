<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error_html = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_html = "Ошибка: CSRF токен недействителен";
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === "" || $password === "") {
            $error_html = "Ошибка: заполните все поля";
        } else {
            try {
                require_once __DIR__ . "/config/db.php";

                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user || !password_verify($password, $user['password'])) {
                    $error_html = "Ошибка: неверный логин или пароль";
                } elseif ($user['banned'] == 1) {
                    $error_html = "Ваш аккаунт заблокирован.";
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];

                    header("Location: /itivp_kursach/home.php");
                    exit;
                }
            } catch (PDOException $e) {
                $error_html = "Ошибка базы данных: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Вход</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/common.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet">

</head>

<body>
    <?php include 'includes/header.php'; ?>
<main>
    <div class="main-container">

        <div class="main-content">
            <h2>Вход в систему</h2>


            <div id="errors">
                <?= !empty($error_html) ? $error_html : '' ?>
            </div>

            <form action="" method="POST">
                <div class="form-item">
                    <label>Логин:</label><br>
                    <input id="username" type="text" name="username" required><br><br>
                </div>
                <div class="form-item">
                    <label>Пароль:</label><br>
                    <input type="password" name="password" required><br><br>
                </div>
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <button type="submit">Войти</button>
            </form>

            <p> Впервые на нашем сайте?
                <a href="register.php">Регистрация</a>
            </p>
        </div>
    </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>

</html>