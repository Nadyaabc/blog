<?php
if (!isset($post))
    return;

$is_admin = ($_SESSION['role'] ?? '') === 'admin';
$post_hidden = !empty($post['hidden']);

if ($post_hidden && !$is_admin) {
    return;
}
?>

<div class="post-card" data-post-id="<?= $post['id'] ?>">
    <?php if ($post_hidden && $is_admin): ?>
        <div class="hidden-post-notice">
            Этот пост скрыт модератором
            <span class="restore-hint">(доступен только администраторам)</span>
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
        <h3><?= htmlspecialchars($post['header']) ?></h3>
        <?php
        $text_limit = 300; 
        $content = htmlspecialchars($post['content']);
        if (strlen($content) > $text_limit) {
            $visible = substr($content, 0, $text_limit);
            echo "<p class='post-text'>
                    <span class='visible-text'>{$visible}</span>
                    ... <a href='post_view.php?id={$post['id']}' class='more-link' style='color:#3b8beb;'>Подробнее</a>
                  </p>";
        } else {
            echo "<p>{$content}</p>";
        }
        ?>
        <?php

        if (!empty($post['media_url'])) {
            $media_files = json_decode($post['media_url'], true);
            if (is_array($media_files)) {
                echo '<div class="post-media-grid">';
                $max_media = 3;
                $count = 0;
                foreach ($media_files as $file) {
                    if ($count >= $max_media)
                        break;

                    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {

                        echo "<img src='{$file}' alt='media' class='clickable-image' data-fullsrc='{$file}'>";
                    } elseif (in_array($ext, ['mp4', 'webm'])) {
                        echo "<video src='{$file}' controls class='post-video'></video>";
                    }
                    $count++;
                }

                if (count($media_files) > $max_media) {
                    $extra = count($media_files) - $max_media;
                    echo "<div class='extra-media'><a href='post_view.php?id={$post['id']}'>+$extra вложений</a></div>";
                }
                echo '</div>';
            }
        }
        ?>

    </div>

    <div class="comments" data-post-id="<?= $post['id'] ?>">
        <h4>Комментарии</h4>

        <div class="comments-list"></div>

        <textarea class="comment-input" placeholder="Написать комментарий..."></textarea>
        <button class="comment-send">Отправить</button>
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
            <a href="post_view.php?id=<?= $post['id'] ?>" class="view-btn">Подробнее</a>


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

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const images = document.querySelectorAll('.clickable-image');

        if (!document.getElementById('lightbox')) {
            const lightbox = document.createElement('div');
            lightbox.id = 'lightbox';
            lightbox.className = 'lightbox';
            lightbox.innerHTML = `
            <span class="lightbox-close">&times;</span>
            <img src="" alt="Увеличенное изображение">
        `;
            document.body.appendChild(lightbox);

            const lightboxImg = lightbox.querySelector('img');
            const closeBtn = lightbox.querySelector('.lightbox-close');

            images.forEach(img => {
                img.addEventListener('click', function () {
                    lightboxImg.src = this.dataset.fullsrc || this.src;
                    lightbox.style.display = 'flex';
                    document.body.style.overflow = 'hidden'; 
                });
            });

            lightbox.addEventListener('click', function (e) {
                if (e.target === lightbox || e.target === closeBtn) {
                    lightbox.style.display = 'none';
                    document.body.style.overflow = '';
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && lightbox.style.display === 'flex') {
                    lightbox.style.display = 'none';
                    document.body.style.overflow = '';
                }
            });
        }
       
    });
</script>