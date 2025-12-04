<?php
session_start();

if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $errors[] = "CSRF токен недействителен";
  }
$secretKey = $_ENV['RECAPTCHA_SECRET_KEY'] ?? '';  if (empty($_POST['g-recaptcha-response'])) {
    $errors[] = "Капча не пройдена";
  } else {
    $captcha = $_POST['g-recaptcha-response'];
    $verify = file_get_contents(
      "https://www.google.com/recaptcha/api/siteverify?secret="
      . $secretKey . "&response=" . $captcha . "&remoteip=" . $_SERVER['REMOTE_ADDR']
    );
    $response = json_decode($verify);
    if (!$response->success) {
      $errors[] = "Google reCAPTCHA не подтверждена";
    }
  }
  $email = trim($_POST['email'] ?? '');
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $password_confirm = $_POST['password_confirm'] ?? '';

  if (!filter_var($email, FILTER_VALIDATE_EMAIL))
    $errors[] = "Ошибка: Некорректный email";
  if (strlen($username) < 3)
    $errors[] = "Ошибка: Логин должен быть не короче 3 символов";
  if ($password !== $password_confirm)
    $errors[] = "Ошибка: Пароли не совпадают";
  if (strlen($password) < 6)
    $errors[] = "Ошибка: Пароль должен быть не менее 6 символов";

  if (empty($errors)) {
   require_once __DIR__ . "/config/db.php"; 
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->rowCount() > 0) {
      $errors[] = "Логин уже занят";
    } else {
      $hash = password_hash($password, PASSWORD_BCRYPT);
      $stmt = $pdo->prepare("
    INSERT INTO users (username, email, password, role, banned, created_at)
    VALUES (?, ?, ?, 'user', 0, NOW())
");
      $stmt->execute([$username, $email, $hash]);
      echo "Регистрация успешна. <a href='login.php'>Войти</a>";
      exit;
    }
  }
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
  <meta charset="UTF-8">
  <title>Регистрация</title>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/common.css">
</head>

<body>
  <?php include 'includes/header.php'; ?>

  <div class="main-container">
    <div class="main-content">


      <h2>Регистрация</h2>

      <div id="errors">
        <?php
        if (!empty($errors)) {
          foreach ($errors as $e)
            echo "<p>$e</p>";
        }
        ?>
      </div>

      <form action="" method="POST">
        <div class="form-item">
          <label>Email:</label><br>
          <input type="email" name="email" required><br><br>
        </div>
        <div class="form-item">
          <label>Логин:</label><br>
          <input type="text" name="username" required><br><br>
        </div>
        <div class="form-item">
          <label>Пароль:</label><br>
          <input type="password" name="password" required><br><br>
        </div>
        <div class="form-item">
          <label>Повторите пароль:</label><br>
          <input type="password" name="password_confirm" required><br><br>
        </div>

        <div class="g-recaptcha" data-sitekey="6LdJYAcsAAAAAMYR8aXGDaLjXUjWzFkYb9oKDP69"></div>

      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <button type="submit">Создать аккаунт</button>
      </form>

      <p>Уже зарегистрированы? <a href="login.php">Войти</a></p>
    </div>
  </div>
  <?php include 'includes/footer.php'; ?>

</body>

</html>