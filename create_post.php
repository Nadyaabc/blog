<?php
session_start();
require_once __DIR__ . '/includes/db_functions.php';

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errors[] = "Ошибка безопасности. Попробуйте снова.";
    } else {
        $header = trim($_POST['header'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $media_type = $_POST['media_type'] ?? 'none';
        if ($header === '')
            $errors[] = "Введите заголовок поста.";
        if (strlen($header) > 100)
            $errors[] = "Заголовок слишком длинный (макс. 100 символов).";
        if ($content === '')
            $errors[] = "Введите текст поста.";
        if (strlen($content) > 5000)
            $errors[] = "Текст слишком длинный (макс. 5000 символов).";

        $media_files = [];
        $upload_dir = __DIR__ . '/uploads/posts/';
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'mp4', 'mp3', 'wav', 'webm'];
        $max_size = 15000 * 1024 * 1024; 

        if (!empty($_FILES['media_files']['name'][0])) {
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            foreach ($_FILES['media_files']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['media_files']['error'][$key] !== UPLOAD_ERR_OK)
                    continue;

                $original_name = basename($_FILES['media_files']['name'][$key]);
                $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
                $size = $_FILES['media_files']['size'][$key];

                if (!in_array($ext, $allowed)) {
                    $errors[] = "Файл <strong>$original_name</strong> — недопустимый формат.";
                    continue;
                }
                if ($size > $max_size) {
                    $errors[] = "Файл <strong>$original_name</strong> — больше 15 МБ.";
                    continue;
                }

                $new_name = uniqid("post_", true) . '.' . $ext;
                $target = $upload_dir . $new_name;

                if (move_uploaded_file($tmp_name, $target)) {
                    $media_files[] = '/itivp_kursach/uploads/posts/' . $new_name;
                } else {
                    $errors[] = "Не удалось загрузить <strong>$original_name</strong>.";
                }
            }
        }
        if (empty($errors)) {
            $media_json = !empty($media_files) ? json_encode($media_files) : null;
            $final_media_type = !empty($media_files) ? 'mixed' : $media_type;

            $stmt = $pdo->prepare("
                INSERT INTO posts (author_id, header, content, media_type, media_url)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $header, $content, $final_media_type, $media_json]);

            $success = true;
            $message = "Пост успешно опубликован!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Создать пост</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/create_post.css">
</head>

<body>

    <?php include 'includes/header.php'; ?>
    <main class="create-post-container">


        <h2>Новый пост</h2>

        <?php
        if ($success) {
            header('Location: profile.php?success=1');
            exit();
        }
        ?>
        <?php if (!empty($errors)): ?>
            <div class="alert error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= $err ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" id="postForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <div class="field">
                <label for="header">Заголовок *</label>
                <input type="text" id="header" name="header" maxlength="100"
                    value="<?= htmlspecialchars($_POST['header'] ?? '') ?>" placeholder="Например: Мой день в Праге"
                    required>
                <small>Макс. 50 символов</small>
            </div>

            <div class="field">
                <label for="content">Текст поста *</label>
                <textarea id="content" name="content" rows="5" maxlength="5000"
                    placeholder="Расскажите, что у вас нового..."
                    required><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>

            </div>


            <div class="field">
                <label for="media_files">Прикрепить файлы</label>
                <input type="file" id="media_files" name="media_files[]" multiple accept="image/*,video/*,audio/*">
                <small>До 15 МБ, JPG, PNG, MP4, MP3 и др.</small>
                <div id="file-preview" class="file-preview"></div>
            </div>

            <div class="actions">
                <button type="submit" class="save-btn" id="submitBtn">
                    <span class="btn-text">Опубликовать</span>
                    <span class="spinner" style="display:none;"></span>
                </button>
                <button type="button" class="cancel-btn"
                    onclick="document.getElementById('postForm').reset(); document.getElementById('file-preview').innerHTML=''">
                    Очистить
                </button>
            </div>

            <a href="profile.php" class="back-link">Назад в профиль</a>
        </form>
    </main>

    <script>
        document.getElementById('media_files').addEventListener('change', function (e) {
            const preview = document.getElementById('file-preview');
            preview.innerHTML = '';
            const files = e.target.files;

            for (let file of files) {
                const div = document.createElement('div');
                div.className = 'file-item';

                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    div.appendChild(img);
                } else if (file.type.startsWith('video/')) {
                    div.innerHTML += '<span class="file-icon">Video</span>';
                } else if (file.type.startsWith('audio/')) {
                    div.innerHTML += '<span class="file-icon">Audio</span>';
                }

                div.innerHTML += ` <strong>${file.name}</strong> <small>(${(file.size / 1024 / 1024).toFixed(2)} МБ)</small>`;
                preview.appendChild(div);
            }
        });

        document.getElementById('postForm').addEventListener('submit', function () {
            document.querySelector('.btn-text').style.display = 'none';
            document.querySelector('.spinner').style.display = 'inline-block';
            document.getElementById('submitBtn').disabled = true;
        });
    </script>

    <?php include 'includes/footer.php'; ?>

</body>

</html>