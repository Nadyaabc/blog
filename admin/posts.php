<?php
$posts = $pdo->query("
    SELECT p.*, u.username, u.id AS user_id
    FROM posts p
    JOIN users u ON p.author_id = u.id
    ORDER BY p.id DESC
")->fetchAll();
?>

<h2>Управление постами</h2>

<div class="filters-bar">
    <div class="filters-search">
        <input type="text" id="searchInput" placeholder="Поиск..." autocomplete="off">
    </div>

    <select id="statusFilter" class="filters-select">
        <option value="all">Все посты</option>
        <option value="visible">Только видимые</option>
        <option value="hidden">Только скрытые</option>
    </select>
</div>

<table class="admin-table" id="adminTable">
    <thead>
        <tr>
            <th>ID</th>
            <th>Автор</th>
            <th>Заголовок</th>
            <th>Статус</th>
            <th>Действие</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($posts as $p): ?>
            <?php
            $isHidden = !empty($p['hidden']);
            $statusText = $isHidden ? 'Скрыт' : 'Видим';
            $btnText = $isHidden ? 'Показать' : 'Скрыть';
            $btnClass = $isHidden ? 'show-btn' : 'hide-btn';
            ?>
            <tr data-id="<?= $p['id'] ?>" data-author="<?= strtolower(htmlspecialchars($p['username'] ?? '')) ?>"
                data-title="<?= strtolower(htmlspecialchars($p['header'] ?? '')) ?>"
                data-hidden="<?= $isHidden ? '1' : '0' ?>">

                <td><?= $p['id'] ?></td>
                <td>
                    <a class="user-link" href="../profile.php?id=<?= $p['user_id'] ?>">
                        <?= htmlspecialchars($p['username']) ?>
                    </a>
                </td>
                <td>
                    <a class="user-link" href="../post_view.php?id=<?= $p['id'] ?>">
                        <?= htmlspecialchars($p['header']) ?>
                    </a>
                </td>
                <td>
                    <span class="status-badge <?= $isHidden ? 'hidden' : 'visible' ?>">
                        <?= $statusText ?>
                    </span>
                </td>
                <td>
                    <button onclick="togglePost(<?= $p['id'] ?>, this)" class="<?= $btnClass ?>">
                        <?= $btnText ?>
                    </button>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if (empty($posts)): ?>
    <p style="text-align: center; color: #666; margin: 40px 0; font-size: 1.1rem;">Постов пока нет</p>
<?php endif; ?>


<script>
    async function togglePost(id, button) {
        const originalText = button.textContent;
        button.disabled = true;
        button.textContent = '⌛';

        try {
            const response = await fetch('toggle_post.php', {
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
                button.className = (isNowHidden ? 'show-btn' : 'hide-btn');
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
                const id = (row.dataset.id || '').toString().toLowerCase();
                const author = (row.dataset.author || '').toLowerCase();
                const title = (row.dataset.title || '').toLowerCase();
                const isHidden = row.dataset.hidden === '1';

                const matchesSearch = query === '' ||
                    id.includes(query) ||
                    author.includes(query) ||
                    title.includes(query);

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