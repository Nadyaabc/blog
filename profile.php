<?php
require_once __DIR__ . '/includes/profile_init.php';
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Профиль</title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/profile.css">
</head>

<body>

    <?php include 'includes/header.php'; ?>
    <main>
        <?php if ($user['is_banned'] === 1): ?>
            <div class="banned-container">
                <div class="banned-box">
                    <img src="assets/banned_user.png" class="banned-icon" alt="" width="100" height="100">

                    <h2>Пользователь заблокирован</h2>
                    <p>Профиль недоступен.</p>

                    <a href="javascript:history.back()" class="back-link">Назад</a>
                </div>

            </div>
        <?php else: ?>
            <div class="main-container">
                <section class="profile-container">
                    <div class="top-section"> <img
                            src="<?= htmlspecialchars($user['avatar_url'] ?? '/itivp_kursach/uploads/avatars/default.png') ?>"
                            alt="Аватар" class="avatar">
                        <div class="stats-wrapper">
                            <div class="username"><?= htmlspecialchars($user['username']) ?></div>

                            <div class="stats">

                                <div class="stat">
                                    <div class="stat-number"><?= $user['posts_count'] ?></div>
                                    <div>Посты</div>
                                </div>

                                <a class="stat link-stat" href="followers.php?user_id=<?= $user['id'] ?>">
                                    <div class="stat-number"><?= $user['followers'] ?></div>
                                    <div>Подписчики</div>
                                </a>

                                <a class="stat link-stat" href="following.php?user_id=<?= $user['id'] ?>">
                                    <div class="stat-number"><?= $user['following'] ?></div>
                                    <div>Подписки</div>
                                </a>

                            </div>
                            <?php if (!$is_owner && $viewer_id != 0): ?>
                                <?php
                                $stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ? AND followee_id = ?");
                                $stmt->execute([$_SESSION['user_id'], $user['id']]);
                                $is_following = $stmt->fetchColumn() > 0;
                                ?>
                                <div class="subscription-btn-wrapper">
                                    <button id="subscription-btn" data-user-id="<?= $user['id'] ?>"
                                        class="<?= $is_following ? 'unfollow' : 'follow' ?>">
                                        <?= $is_following ? 'Отписаться' : 'Подписаться' ?>
                                    </button>
                                </div>
                                <button id="reportUserBtn" class="report-btn" data-user-id="<?= $user['id'] ?>">
                                    Пожаловаться
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="bio-container">
                        <h3>О себе</h3>
                        <div class="bio"> <?= !empty($user['bio']) ? htmlspecialchars($user['bio']) : "Нет описания" ?>
                        </div>
                    </div>
                    <?php if (isset($_GET['success'])): ?>
                        <div class="alert-success">
                            <span>Пост успешно опубликован!</span>
                        </div>
                    <?php endif; ?>
                    <div class="posts-section">
                        <?php if ($is_owner): ?>
                            <div class="create-post-wrapper">
                                <a href="create_post.php" class="create-post-btn">+ Создать пост</a>
                            </div>
                        <?php endif; ?>


                        <?php if (!empty($posts)): ?>
                            <?php foreach ($posts as $post): ?>
                                <?php include __DIR__ . '/includes/post_card.php'; ?>
                            <?php endforeach; ?>

                        <?php else: ?>
                            <p class="no-posts">Постов пока нет.</p>
                        <?php endif; ?>

                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?= $page - 1 ?>" class="page-btn prev">← Назад</a>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <a href="?page=<?= $i ?>" class="page-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                                <?php endfor; ?>

                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?= $page + 1 ?>" class="page-btn next">Вперёд →</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                    </div>
                </section>
            </div>
        <?php endif; ?>
        <div id="reportModal" class="modal" style="display:none;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Пожаловаться на пользователя</h3>
                    <span class="close">&times;</span>
                </div>
                <div class="modal-body">
                    <p>Укажите причину жалобы:</p>
                    <textarea id="reportReason" rows="5" placeholder="Опишите проблему..."></textarea>
                    <div class="modal-actions">
                        <button id="cancelReport" class="cancel-btn">Отмена</button>
                        <button id="submitReport" class="save-btn">Отправить жалобу</button>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('subscription-btn');
            if (!btn) return;

            btn.addEventListener('click', () => {
                const userId = btn.dataset.userId;
                const action = btn.classList.contains('follow') ? 'follow' : 'unfollow';

                fetch('follow_action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=${action}&target_id=${userId}`
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            if (action === 'follow') {
                                btn.textContent = 'Отписаться';
                                btn.classList.remove('follow');
                                btn.classList.add('unfollow');
                            } else {
                                btn.textContent = 'Подписаться';
                                btn.classList.remove('unfollow');
                                btn.classList.add('follow');
                            }
                            const followersStat = document.querySelector('.link-stat[href$="followers.php?user_id=' + userId + '"] .stat-number');
                            if (followersStat) followersStat.textContent = data.followers_count;
                        } else {
                            alert('Ошибка: ' + (data.error || 'неизвестно'));
                        }
                    })
                    .catch(() => alert('Ошибка сети'));
            });
        });
    </script>
    <div id="imgModal" class="modal">
        <span class="close">&times;</span>
        <img class="modal-content" id="modalImg">
    </div>

    <script>
        document.querySelectorAll('.like-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const postId = this.dataset.postId;
                if (<?= $viewer_id ?> === 0) {
                    alert("Войдите, чтобы ставить лайки");
                    return;
                }
                fetch("like_post.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: "post_id=" + postId
                })
                    .then(response => {
                        if (!response.ok) throw new Error("Network error");
                        return response.json();
                    })
                    .then(data => {
                        if (data.error) {
                            alert("Ошибка: " + data.error);
                            return;
                        }

                        const countLink = btn.nextElementSibling.querySelector('a');
                        if (countLink) {
                            countLink.textContent = data.count;
                        }

                        if (data.status === "liked") {
                            btn.classList.add("liked");
                        } else {
                            btn.classList.remove("liked");
                        }
                    })
                    .catch(err => {
                        console.error("Like error:", err);
                        alert("Ошибка сети");
                    });
            });
        });

    </script>
    <script src="js/comments.js"></script>

    <?php include 'includes/footer.php'; ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const reportBtn = document.getElementById('reportUserBtn');
            const modal = document.getElementById('reportModal');
            const closeBtn = modal.querySelector('.close');
            const cancelBtn = document.getElementById('cancelReport');
            const submitBtn = document.getElementById('submitReport');
            const reasonInput = document.getElementById('reportReason');

            if (!reportBtn) return;

            let targetUserId = reportBtn.dataset.userId;

            reportBtn.addEventListener('click', () => {
                modal.style.display = 'block';
                reasonInput.focus();
            });

            closeBtn.onclick = cancelBtn.onclick = () => {
                modal.style.display = 'none';
                reasonInput.value = '';
            };

            window.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.style.display = 'none';
                    reasonInput.value = '';
                }
            });
            submitBtn.addEventListener('click', () => {
                const reason = reasonInput.value.trim();
                if (reason.length < 10) {
                    alert('Причина должна быть не короче 10 символов');
                    return;
                }

                fetch('report_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `target_id=${targetUserId}&reason=${encodeURIComponent(reason)}`
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            alert('Жалоба отправлена. Спасибо!');
                            modal.style.display = 'none';
                            reasonInput.value = '';
                            reportBtn.disabled = true;
                            reportBtn.textContent = 'Жалоба отправлена';
                        } else {
                            alert('Ошибка: ' + (data.error || 'неизвестно'));
                        }
                    })
                    .catch(() => alert('Ошибка сети'));
            });
        });
    </script>
</body>

</html>