<?php
require_once __DIR__ . '/includes/db_functions.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

if (!$user) {
    die("Пользователь не найден");
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$flash_success = $_SESSION['flash_success'] ?? null;
$flash_error = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="utf-8">
    <title>Редактировать профиль — <?= htmlspecialchars($user['username']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/edit_page.css">
    <link rel="stylesheet" href="css/buttons.css">
    <link rel="stylesheet" href="css/common.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <main>
        <div class="main-container">
            <section class="edit-wrapper">
                <h2>Редактировать профиль</h2>

                <?php if ($flash_success): ?>
                    <div class="flash-success"><?= htmlspecialchars($flash_success) ?></div>
                <?php endif; ?>
                <?php if ($flash_error): ?>
                    <div class="flash-error"><?= htmlspecialchars($flash_error) ?></div>
                <?php endif; ?>

                <form action="update_profile.php" method="post" enctype="multipart/form-data" id="editProfileForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">

                    <div class="form-row">
                        <div class="form-col" style="max-width:160px;">
                            <label>Аватар</label>
                            <img id="avatarPreview" class="avatar-preview"
                                src="<?= htmlspecialchars($user['avatar_url'] ?? '/itivp_kursach/uploads/avatars/default.png') ?>"
                                alt="Аватар">
                            <div class="small-muted">Рекомендуемый размер: 300×300</div>

                            <div style="margin-top:8px;">
                                <input type="file" name="avatar" id="avatarInput" accept="image/*">
                            </div>

                            <div style="margin-top:8px;">
                                <label style="display:flex;align-items:center;gap:8px;">
                                    <input type="checkbox" name="remove_avatar" id="removeAvatar">
                                    <span class="hint">Удалить текущий аватар</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-col">
                            <label for="username">Имя пользователя</label>
                            <input type="text" id="username" name="username"
                                value="<?= htmlspecialchars($user['username']) ?>" required maxlength="50">

                            <label for="email" style="margin-top:12px;">Email</label>
                            <input type="email" id="email" name="email"
                                value="<?= htmlspecialchars($user['email'] ?? '') ?>" required maxlength="100">

                            <label for="description" style="margin-top:12px;">Описание (bio)</label>
                            <textarea id="description" name="description"
                                maxlength="255"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                            <div class="small-muted">Короткое описание — максимум 255 символов.</div>
                        </div>
                    </div>

                    <hr style="margin:18px 0;border:none;border-top:1px solid #eee;">

                    <h4>Смена пароля (по желанию)</h4>
                    <div class="password-form">
                        
                            <div class="form-col">
                                <label for="current_password">Текущий пароль</label>
                                <input type="password" id="current_password" name="current_password"
                                    autocomplete="current-password" placeholder="Оставьте пустым, если не менять">
                            </div>

                            <div class="form-col">
                                <label for="new_password">Новый пароль</label>
                                <input type="password" id="new_password" name="new_password" autocomplete="new-password"
                                    placeholder="Оставьте пустым, если не менять">
                                <div class="hint">Пароль минимум 8 символов. Подтвердите в следующем поле.</div>
                            </div>

                            <div class="form-col">
                                <label for="new_password_confirm">Подтвердите новый пароль</label>
                                <input type="password" id="new_password_confirm" name="new_password_confirm"
                                    autocomplete="new-password" placeholder="Повторите новый пароль">
                            </div>
                        
                    </div>
                    <div class="actions">
                        <button type="submit" class="save-btn">Сохранить изменения</button>
                        <a href="profile.php" class="cancel-btn">Отмена</a>
                    </div>
                </form>
            </section>
        </div>
    </main>

    <script>
        const avatarInput = document.getElementById('avatarInput');
        const avatarPreview = document.getElementById('avatarPreview');
        const removeAvatar = document.getElementById('removeAvatar');

        avatarInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                alert('Пожалуйста, выберите файл изображения.');
                avatarInput.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                avatarPreview.src = ev.target.result;
                removeAvatar.checked = false;
            }
            reader.readAsDataURL(file);
        });

        removeAvatar.addEventListener('change', () => {
            if (removeAvatar.checked) {
                avatarPreview.src = '/itivp_kursach/uploads/avatars/default.png';
                avatarInput.value = '';
            }
        });

        document.getElementById('editProfileForm').addEventListener('submit', (e) => {
            const newP = document.getElementById('new_password').value;
            const newPC = document.getElementById('new_password_confirm').value;
            if (newP || newPC) {
                if (newP.length < 8) {
                    e.preventDefault();
                    alert('Новый пароль должен быть не менее 8 символов.');
                    return;
                }
                if (newP !== newPC) {
                    e.preventDefault();
                    alert('Новый пароль и подтверждение не совпадают.');
                    return;
                }
            }
        });
    </script>

    <?php include 'includes/footer.php'; ?>
</body>

</html>