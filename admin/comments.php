<?php
$comments = $pdo->query("
    SELECT c.*, u.username, u.id AS user_id, p.header AS post_title
    FROM comments c
    JOIN users u ON c.author_id = u.id
    JOIN posts p ON c.post_id = p.id
    ORDER BY c.id DESC
")->fetchAll();
?>

<h2>Управление комментариями</h2>

<div class="filters-bar">
    <div class="filters-search">
        <input type="text" id="searchInput" placeholder="Поиск..." autocomplete="off">
    </div>

    <select id="statusFilter"  class="filters-select">
        <option value="all">Все комментарии</option>
        <option value="visible">Только видимые</option>
        <option value="hidden">Только скрытые</option>
    </select>
</div>

<table class="admin-table" id="adminTable">
    <thead>
        <tr>
            <th>ID</th>
            <th>Автор</th>
            <th>Пост</th>
            <th>Текст комментария</th>
            <th>Статус</th>
            <th>Действие</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($comments as $c): ?>
            <?php
            $isHidden = !empty($c['hidden']);
            $statusText = $isHidden ? 'Скрыт' : 'Видим';
            $buttonText = $isHidden ? 'Показать' : 'Скрыть';
            $buttonClass = $isHidden ? 'show-btn' : 'hide-btn';
            ?>
            <tr data-id="<?= $c['id'] ?>" data-author="<?= strtolower(htmlspecialchars($c['username'] ?? '')) ?>"
                data-post="<?= strtolower(htmlspecialchars($c['post_title'] ?? '')) ?>"
                data-content="<?= strtolower(htmlspecialchars($c['content'] ?? '')) ?>"
                data-hidden="<?= $isHidden ? '1' : '0' ?>">

                <td><?= $c['id'] ?></td>
                <td>
                    <a class="user-link" href="../profile.php?id=<?= $c['user_id'] ?>">
                        <?= htmlspecialchars($c['username']) ?>
                    </a>
                </td>
                <td>
                    <a class="user-link" href="../post_view.php?id=<?= $c['post_id'] ?>">
                        <?= htmlspecialchars($c['post_title']) ?>
                    </a>
                </td>
<td class="comment-text clickable-comment" 
    data-post-id="<?= $c['post_id'] ?>" 
    data-comment-id="<?= $c['id'] ?>"
    style="cursor: pointer; position: relative;">
    <?= nl2br(htmlspecialchars($c['content'])) ?>
</td>                <td class="status-cell">
                    <span class="status-badge <?= $isHidden ? 'hidden' : 'visible' ?>">
                        <?= $statusText ?>
                    </span>
                </td>
                <td>
                    <button onclick="toggleComment(<?= $c['id'] ?>, this)" class="<?= $buttonClass ?>">
                        <?= $buttonText ?>
                    </button>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if (empty($comments)): ?>
    <p style="text-align: center; color: #666; margin: 40px 0; font-size: 1.1rem;">
        Комментариев пока нет
    </p>
<?php endif; ?>


<script>
    async function toggleComment(id, button) {
        const originalText = button.textContent;
        button.disabled = true;
        button.textContent = '⏳';

        try {
            const response = await fetch('toggle_comment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + id
            });

            const result = await response.json();

            if (result.success) {
                const row = button.closest('tr');
                const isNowHidden = result.hidden;

                row.dataset.hidden = isNowHidden ? '1' : '0';
                row.querySelector('.status-badge').textContent = isNowHidden ? 'Скрыт' : 'Видим';

                button.textContent = isNowHidden ? 'Показать' : 'Скрыть';
                button.className = isNowHidden ? 'show-btn' : 'hide-btn';
            } else {
                alert('Ошибка: ' + (result.error || 'Не удалось изменить статус'));
                button.textContent = originalText;
            }
        } catch (e) {
            alert('Ошибка соединения');
            button.textContent = originalText;
        } finally {
            button.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('searchInput');
        const statusFilter = document.getElementById('statusFilter');
        const rows = document.querySelectorAll('#adminTable tbody tr');

        function filterTable() {
            const query = searchInput.value.trim().toLowerCase();
            const filterValue = statusFilter.value;

            rows.forEach(row => {
                const id = (row.dataset.id || '').toLowerCase();
                const author = (row.dataset.author || '').toLowerCase();
                const post = (row.dataset.post || '').toLowerCase();
                const content = (row.dataset.content || '').toLowerCase();
                const isHidden = row.dataset.hidden === '1';

                const matchesSearch = !query ||
                    id.includes(query) ||
                    author.includes(query) ||
                    post.includes(query) ||
                    content.includes(query);

                let matchesFilter = true;
                if (filterValue === 'visible') matchesFilter = !isHidden;
                if (filterValue === 'hidden') matchesFilter = isHidden;

                row.style.display = (matchesSearch && matchesFilter) ? '' : 'none';
            });
        }

        searchInput.addEventListener('input', filterTable);
        statusFilter.addEventListener('change', filterTable);
        filterTable(); 
    });
    
</script>

<script>
document.querySelectorAll('.clickable-comment').forEach(cell => {
    cell.addEventListener('click', function() {
        const postId = this.dataset.postId;
        const commentId = this.dataset.commentId;

        if (!postId || !commentId) return;

        const url = `../post_view.php?id=${postId}#comment-${commentId}`;

        if (window.location.pathname.includes('post_view.php') && window.location.search.includes(`id=${postId}`)) {
            const target = document.querySelector(`[data-comment-id="${commentId}"]`);
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                target.classList.add('highlight-comment');
                setTimeout(() => target.classList.remove('highlight-comment'), 5000);
                return;
            }
        }

        window.open(url, '_blank');
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const hash = window.location.hash;
    if (!hash.startsWith('#comment-')) return;

    const commentId = hash.replace('#comment-', '');
    const commentElement = document.querySelector(`[data-comment-id="${commentId}"]`);

    if (commentElement) {
        setTimeout(() => {
            commentElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            commentElement.classList.add('highlight-comment');

            setTimeout(() => {
                commentElement.classList.remove('highlight-comment');
            }, 5000);
        }, 500);
    }
});
</script>