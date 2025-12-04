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
$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($post_id <= 0) {
    die("Неверный ID поста.");
}
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND author_id = ?");
$stmt->execute([$post_id, $user_id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    die("Пост не найден или вы не автор.");
}

$errors = [];
$success = false;
$existing_media = $post['media_url'] ? json_decode($post['media_url'], true) : [];
$keep_media = $existing_media;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errors[] = "Ошибка безопасности. Попробуйте снова.";
    } else {
        $header = trim($_POST['header'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($header === '') $errors[] = "Введите заголовок.";
        if (strlen($header) > 100) $errors[] = "Заголовок слишком длинный (макс. 100 символов).";
        if ($content === '') $errors[] = "Введите текст поста.";
        if (strlen($content) > 5000) $errors[] = "Текст слишком длинный (макс. 5000 символов).";

        $remove_files = $_POST['remove_files'] ?? [];
        if (is_array($remove_files)) {
            foreach ($remove_files as $file_path) {
                $file_path = trim($file_path);
                if (in_array($file_path, $existing_media)) {
                    $full_path = __DIR__ . $file_path;
                    if (file_exists($full_path)) {
                        unlink($full_path);
                    }
                    $keep_media = array_diff($keep_media, [$file_path]);
                }
            }
        }

        $upload_dir = __DIR__ . '/uploads/posts/';
        $allowed = ['jpg','jpeg','png','gif','mp4','mp3','wav','webm'];
        $max_size = 15 * 1024 * 1024;

        if (!empty($_FILES['media_files']['name'][0])) {
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            foreach ($_FILES['media_files']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['media_files']['error'][$key] !== UPLOAD_ERR_OK) continue;

                $name = basename($_FILES['media_files']['name'][$key]);
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $size = $_FILES['media_files']['size'][$key];

                if (!in_array($ext, $allowed)) {
                    $errors[] = "Файл <strong>$name</strong> — недопустимый формат.";
                    continue;
                }
                if ($size > $max_size) {
                    $errors[] = "Файл <strong>$name</strong> — больше 15 МБ.";
                    continue;
                }

                $new_name = uniqid("post_", true) . '.' . $ext;
                $target = $upload_dir . $new_name;
                $url = '/itivp_kursach/uploads/posts/' . $new_name;

                if (move_uploaded_file($tmp_name, $target)) {
                    $keep_media[] = $url;
                } else {
                    $errors[] = "Не удалось загрузить <strong>$name</strong>.";
                }
            }
        }

        if (empty($errors)) {
            $media_json = !empty($keep_media) ? json_encode(array_values($keep_media)) : null;

            $stmt = $pdo->prepare("
                UPDATE posts 
                SET header = ?, content = ?, media_url = ?, edited_at = NOW()
                WHERE id = ? AND author_id = ?
            ");
            $stmt->execute([$header, $content, $media_json, $post_id, $user_id]);

            $success = true;
            $existing_media = $keep_media; 
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактировать пост</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/buttons.css">
    <link rel="stylesheet" href="css/create_post.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="create-post-container">
    <h2>Редактировать пост</h2>

    <?php if ($success): ?>
        <div class="alert success">
            Пост обновлён!
            <a href="profile.php" class="alert-link">В профиль</a>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= $err ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" id="editForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <div class="field">
            <label for="header">Заголовок *</label>
            <input type="text" id="header" name="header" maxlength="100"
                   value="<?= htmlspecialchars($_POST['header'] ?? $post['header']) ?>" required>
            <small>Макс. 100 символов</small>
        </div>

        <div class="field">
            <label for="content">Текст поста *</label>
            <textarea id="content" name="content" rows="5" maxlength="5000" required>
<?= htmlspecialchars($_POST['content'] ?? $post['content']) ?></textarea>
            <small>Макс. 5000 символов</small>
        </div>

        <?php if (!empty($existing_media)): ?>
            <div class="field">
                <label>Текущие файлы:</label>
                <div class="existing-media">
                    <?php foreach ($existing_media as $file): ?>
                        <?php 
                            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                            $is_image = in_array($ext, ['jpg','jpeg','png','gif']);
                            $is_video = in_array($ext, ['mp4','webm']);
                            $is_audio = in_array($ext, ['mp3','wav']);
                        ?>
                        <div class="media-item">
                            <?php if ($is_image): ?>
                                <img src="<?= htmlspecialchars($file) ?>" alt="">
                            <?php elseif ($is_video): ?>
                                <video src="<?= htmlspecialchars($file) ?>" controls></video>
                            <?php elseif ($is_audio): ?>
                                <audio src="<?= htmlspecialchars($file) ?>" controls></audio>
                            <?php else: ?>
                                <span class="file-icon">File</span>
                            <?php endif; ?>

                            <div class="media-info">
                                <strong><?= htmlspecialchars(basename($file)) ?></strong>
                            </div>

                            <label class="remove-checkbox">
                                <input type="checkbox" name="remove_files[]" value="<?= htmlspecialchars($file) ?>">
                                <span>Удалить</span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <small>Отметьте, чтобы удалить</small>
            </div>
        <?php endif; ?>

        <div class="field">
            <label for="media_files">Добавить файлы</label>
            <div class="file-upload-area" id="fileUploadArea">
                <input type="file" id="fileInput" name="media_files[]" multiple accept="image/*,video/*,audio/*">
            </div>
            <div id="fileList" class="file-list"></div>
            <small>До 15 МБ, макс. 10 файлов</small>
        </div>

        <div class="actions">
            <button type="submit" class="save-btn">
                <span class="btn-text">Сохранить</span>
                <span class="spinner" style="display:none;"></span>
            </button>
            <a href="profile.php" class="cancel-btn">Отмена</a>
            
        </div>
        
            <a href="profile.php" class="back-link">Назад в профиль</a>
    </form>
</main>

<script>
    const fileInput = document.getElementById('fileInput');
    const fileList = document.getElementById('fileList');
    const uploadArea = document.getElementById('fileUploadArea');
    const btnAdd = uploadArea.querySelector('.btn-add');
    let selectedFiles = [];

    btnAdd.addEventListener('click', () => fileInput.click());

    ['dragover', 'dragenter'].forEach(e => uploadArea.addEventListener(e, ev => {
        ev.preventDefault();
        uploadArea.classList.add('dragover');
    }));
    ['dragleave', 'drop'].forEach(e => uploadArea.addEventListener(e, ev => {
        ev.preventDefault();
        uploadArea.classList.remove('dragover');
    }));
    uploadArea.addEventListener('drop', e => {
        e.preventDefault();
        addFiles(e.dataTransfer.files);
    });

    fileInput.addEventListener('change', () => {
        if (fileInput.files.length) {
            addFiles(fileInput.files);
            fileInput.value = '';
        }
    });

    function addFiles(newFiles) {
        const files = Array.from(newFiles);
        const total = selectedFiles.length + files.length;
        if (total > 10) {
            alert('Максимум 10 файлов!');
            return;
        }
        files.forEach(f => {
            if (!selectedFiles.find(sf => sf.name === f.name && sf.size === f.size)) {
                selectedFiles.push(f);
            }
        });
        renderFiles();
    }

    function renderFiles() {
        fileList.innerHTML = '';
        selectedFiles.forEach((f, i) => {
            const div = document.createElement('div');
            div.className = 'file-item';
            let preview = '';
            if (f.type.startsWith('image/')) {
                preview = `<img src="${URL.createObjectURL(f)}">`;
            } else if (f.type.startsWith('video/')) {
                preview = '<span class="file-icon">Video</span>';
            } else if (f.type.startsWith('audio/')) {
                preview = '<span class="file-icon">Audio</span>';
            }
            div.innerHTML = `
                ${preview}
                <div class="file-info">
                    <strong>${f.name}</strong>
                    <small>${(f.size/1024/1024).toFixed(2)} МБ</small>
                </div>
                <button type="button" class="remove-file" onclick="removeFile(${i})">Remove</button>
            `;
            fileList.appendChild(div);
        });
    }

    window.removeFile = function(i) {
        selectedFiles.splice(i, 1);
        renderFiles();
    };
    document.getElementById('editForm').addEventListener('submit', function() {
        if (selectedFiles.length === 0) return;
        const dt = new DataTransfer();
        selectedFiles.forEach(f => dt.items.add(f));
        fileInput.files = dt.files;

        document.querySelector('.btn-text').style.display = 'none';
        document.querySelector('.spinner').style.display = 'inline-block';
        document.getElementById('submitBtn').disabled = true;
    });
    document.querySelectorAll('input[name="remove_files[]"]').forEach(cb => {
        cb.addEventListener('change', function() {
            this.closest('.media-item').classList.toggle('removing', this.checked);
        });
    });
</script>

<?php include 'includes/footer.php'; ?>

</body>
</html>