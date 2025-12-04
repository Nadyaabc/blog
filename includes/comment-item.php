
<div class="comment-item" data-comment-id="<?= $comment['id'] ?>">
    <img src="<?= htmlspecialchars($comment['avatar_url'] ?? '/../itivp_kursach/uploads/avatars/default.png') ?>" class="comment-avatar" alt="">
    <div class="comment-content">
        <div class="comment-header">
            <b><?= htmlspecialchars($comment['username']) ?></b>
            <span class="comment-date"><?= $date ?></span>
            <?php if ($comment['is_owner']): ?>
                <div class="comment-actions">
                    <button class="edit-comment-btn" title="Редактировать">
                        <img src="/../itivp_kursach/assets/edit.png" alt="Edit" class="action-icon">
                    </button>
                    <button class="delete-comment-btn" title="Удалить">
                        <img src="/../itivp_kursach/assets/trashbin.png" alt="Delete" class="action-icon">
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <p class="comment-text"><?= nl2br(htmlspecialchars($comment['content'])) ?></p>
    </div>
</div>