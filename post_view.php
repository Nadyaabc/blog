<?php
require_once __DIR__ . '/includes/db_functions.php';
session_start();

$is_guest = empty($_SESSION['user_id']);
$viewer_id = $is_guest ? 0 : intval($_SESSION['user_id']);

$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($post_id <= 0) {
    echo "Пост не найден";
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.*, u.username, u.avatar_url,
           EXISTS(SELECT 1 FROM likes WHERE user_id = :viewer AND post_id = p.id) AS is_liked,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS likes_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND hidden = 0) AS comments_count
    FROM posts p
    JOIN users u ON u.id = p.author_id
    WHERE p.id = :post_id
      AND (p.hidden = 0 OR :is_admin = 1)
");
$stmt->execute([
    ':viewer' => $viewer_id,
    ':post_id' => $post_id,
    ':is_admin' => ($_SESSION['role'] ?? '') === 'admin' ? 1 : 0
]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    echo "Пост не найден";
    exit;
}

$is_owner = !$is_guest && $viewer_id == $post['author_id'];
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($post['header']) ?></title>
    <link rel="stylesheet" href="css/post.css">
    <link rel="stylesheet" href="css/buttons.css">
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/comments.css">

    <link rel="stylesheet" href="css/modal.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet">


</head>

<body>
    <?php include 'includes/header.php'; ?>

    <main>
        <div class="post-card" data-post-id="<?= $post['id'] ?>">
            <?php if ($post['hidden'] && ($_SESSION['role'] ?? '') === 'admin'): ?>
                <div class="hidden-post-notice">
                    Этот пост скрыт модератором
                    <span class="restore-hint">(вы видите его, потому что вы — администратор)</span>
                </div>
            <?php endif; ?>

            <div class="post-header">
                <img src="<?= htmlspecialchars($post['avatar_url'] ?? '/itivp_kursach/uploads/avatars/default.png') ?>"
                    class="post-avatar">
                <div class="post-info">
                    <a class="post-username" href="profile.php?id=<?= $post['author_id'] ?>">
                        <?= htmlspecialchars($post['username']) ?>
                    </a>
                    <div class="post-date"><?= date('d.m.Y в H:i', strtotime($post['created_at'])) ?></div>
                </div>
            </div>

            <div class="post-content">
                <h2><?= htmlspecialchars($post['header']) ?></h2>
                <p><?= nl2br(htmlspecialchars($post['content'])) ?></p>

                <?php
                if (!empty($post['media_url'])) {
                    $media_files = json_decode($post['media_url'], true);
                    if (is_array($media_files) && count($media_files) > 0) {
                        echo '<div class="post-media-grid">';
                        foreach ($media_files as $index => $file) {
                            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

                            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                                echo "
                <div class='media-item'>
                    <img src='{$file}' 
                         alt='Изображение поста' 
                         class='post-image clickable-image' 
                         data-index='{$index}'
                         style='cursor: zoom-in;'>
                </div>";
                            } elseif (in_array($ext, ['mp4', 'webm', 'mov'])) {
                                echo "
                <div class='media-item'>
                    <video src='{$file}' controls class='post-video'></video>
                </div>";
                            } elseif (in_array($ext, ['mp3', 'wav', 'ogg'])) {
                                echo "<audio src='{$file}' controls style='width:100%; margin:10px 0;'></audio>";
                            }
                        }
                        echo '</div>';
                    }
                }
                ?>
            </div>
            <div class="comments" data-post-id="<?= $post['id'] ?>">
                <h3>Комментарии (<?= $post['comments_count'] ?>)</h3>

                <div class="comments-container">
                    <div class="comments-list"></div>

                    <div class="comment-form">
                        <textarea class="comment-input" placeholder="Написать комментарий..."></textarea>
                        <button class="comment-send">Отправить</button>
                    </div>
                </div>
            </div>
            <div class="post-actions">
                <div class="left-actions">

                    <span class="action-item like-btn <?= $post['is_liked'] ? 'liked' : '' ?>"
                        data-post-id="<?= $post['id'] ?>">
                        <img src="assets/like.png" class="icon-like">
                    </span>

                    <span class="like-count">
                        <a href="like_list.php?post_id=<?= $post['id'] ?>">
                            <?= $post['likes_count'] ?>
                        </a>
                    </span>

                    <span class="action-item comment-btn">
                        <img src="assets/comment.png" class="icon-comment">
                        <span class="comment-count"><?= $post['comments_count'] ?></span>
                    </span>
                </div>
                <div class="right-actions">
                    <?php if (!$is_owner && !$is_guest): ?>
                        <?php
                        $stmt = $pdo->prepare("SELECT id FROM complaints WHERE sender_id = ? AND target_id = ? AND type = 'post'");
                        $stmt->execute([$_SESSION['user_id'], $post['id']]);
                        $already_reported = $stmt->fetch() !== false;
                        ?>
                        <button id="reportPostBtn" class="report-post-btn <?= $already_reported ? 'reported' : '' ?>"
                            data-post-id="<?= $post['id'] ?>" <?= $already_reported ? 'disabled' : '' ?>>
                            <img src="assets/flag<?= $already_reported ? '-filled' : '' ?>.png" alt="Пожаловаться"
                                class="action-icon">
                            <span><?= $already_reported ? 'Жалоба отправлена' : 'Пожаловаться' ?></span>
                        </button>
                    <?php endif; ?>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <button class="hide-post-btn <?= $post['hidden'] ? 'restore' : 'hide' ?>"
                            data-post-id="<?= $post['id'] ?>">
                            <img src="assets/<?= $post['hidden'] ? 'eye' : 'hide' ?>.png" alt="" class="action-icon">
                            <span><?= $post['hidden'] ? 'Восстановить' : 'Скрыть пост' ?></span>
                        </button>
                    <?php endif; ?>
                    <?php if ($is_owner && !$is_guest): ?>
                        <a href="edit_post.php?id=<?= $post['id'] ?>" class="edit-btn">Редактировать</a>
                        <form action="delete_post.php" method="POST" class="delete-form"
                            onsubmit="return confirm('Удалить пост?');">
                            <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                            <button type="submit" class="delete-btn">Удалить</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>
    <div id="reportModal" class="modal" style="display:none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Пожаловаться на пост</h3>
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
    <script>
        window.isAdmin = <?= ($_SESSION['role'] ?? '') === 'admin' ? 'true' : 'false' ?>;
    </script>
    <script src="js/comments.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const hash = window.location.hash;

            if (hash.startsWith('#comment-')) {
                const postCard = document.querySelector('.post-card');
                if (!postCard) return;

                const commentsBlock = postCard.querySelector('.comments');
                const commentBtn = postCard.querySelector('.comment-btn');

                commentsBlock.classList.add('active');

                if (commentBtn) {
                    commentBtn.classList.add('active');
                }

                const manager = postCard.commentsManager;
                if (manager && typeof manager.loadComments === 'function') {
                    manager.loadComments();
                }
            }
        });
        function highlightCommentFromHash() {
            const hash = window.location.hash;
            if (!hash.startsWith('#comment-')) return;

            const commentId = hash.replace('#comment-', '');
            const commentElement = document.getElementById('comment-' + commentId);

            if (commentElement) {
                setTimeout(() => {
                    commentElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    commentElement.classList.add('highlight-comment');

                    setTimeout(() => {
                        commentElement.classList.remove('highlight-comment');
                    }, 6000);
                }, 300);
            }
        }

        document.addEventListener('commentsLoaded', highlightCommentFromHash);
    </script>
    <?php include 'includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            document.querySelectorAll('.like-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    const postId = this.dataset.postId;
                    const likeCountEl = this.closest('.post-actions').querySelector('.like-count a');

                    fetch("like_post.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/x-www-form-urlencoded" },
                        body: "post_id=" + postId
                    })
                        .then(r => r.json())
                        .then(data => {
                            if (data.status === "liked") btn.classList.add("liked");
                            else btn.classList.remove("liked");

                            likeCountEl.textContent = data.count;
                        });
                });
            });
            const reportBtn = document.getElementById('reportPostBtn');
            const modal = document.getElementById('reportModal');
            if (reportBtn && modal) {
                const closeBtn = modal.querySelector('.close');
                const cancelBtn = document.getElementById('cancelReport');
                const submitBtn = document.getElementById('submitReport');
                const reasonInput = document.getElementById('reportReason');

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
                    if (reason.length < 5) {
                        alert('Причина должна быть не короче 5 символов');
                        return;
                    }

                    fetch('report_post.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `post_id=<?= $post['id'] ?>&reason=${encodeURIComponent(reason)}`
                    })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                alert('Жалоба отправлена. Спасибо!');
                                modal.style.display = 'none';
                                reasonInput.value = '';
                                reportBtn.disabled = true;
                                reportBtn.classList.add('reported');
                                reportBtn.querySelector('img').src = 'assets/flag-filled.png';
                                reportBtn.querySelector('span').textContent = 'Жалоба отправлена';
                            } else {
                                alert('Ошибка: ' + (data.error || 'неизвестно'));
                            }
                        });
                });
            }
            const images = document.querySelectorAll('.clickable-image');

            let lightbox = document.querySelector('.lightbox-overlay');
            if (!lightbox) {
                lightbox = document.createElement('div');
                lightbox.className = 'lightbox-overlay';
                lightbox.innerHTML = `
            <span class="lightbox-close">×</span>
            <img class="lightbox-image" src="" alt="Полноэкранное изображение">
        `;
                document.body.appendChild(lightbox);
            }

            const lightboxImg = lightbox.querySelector('.lightbox-image');
            const closeBtn = lightbox.querySelector('.lightbox-close');

            images.forEach(img => {
                img.addEventListener('click', function () {
                    lightboxImg.src = this.src;
                    lightbox.classList.add('active');
                    document.body.style.overflow = 'hidden';
                });
            });

            function closeLightbox() {
                lightbox.classList.remove('active');
                setTimeout(() => {
                    lightboxImg.src = '';
                    document.body.style.overflow = '';
                }, 300);
            }

            closeBtn.onclick = closeLightbox;
            lightbox.onclick = (e) => {
                if (e.target === lightbox || e.target === closeBtn) closeLightbox();
            };

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && lightbox.classList.contains('active')) {
                    closeLightbox();
                }
            });
            document.querySelectorAll('.hide-post-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    const postId = this.dataset.postId;
                    const isHidden = this.classList.contains('restore');
                    const action = isHidden ? 'restore' : 'hide';

                    if (!confirm(isHidden
                        ? 'Восстановить этот пост? Он снова появится в ленте.'
                        : 'Скрыть этот пост? Он исчезнет из ленты для всех пользователей.'
                    )) {
                        return;
                    }

                    fetch('hide_post.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `post_id=${postId}&action=${action}`
                    })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert('Ошибка: ' + (data.error || 'неизвестно'));
                            }
                        })
                        .catch(() => alert('Ошибка сети'));
                });
            });

        });
    </script>
</body>

</html>
</body>

</html>