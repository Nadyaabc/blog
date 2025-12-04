<?php
$items = $pdo->query("
    SELECT c.*, u.username AS sender_name
    FROM complaints c
    JOIN users u ON c.sender_id=u.id
    WHERE c.status='open'
    ORDER BY c.id DESC
")->fetchAll();
?>

<h2>Открытые жалобы</h2>
<div class="filters-bar">
    <div class="filters-search">
        <input type="text" id="searchInput" placeholder="Поиск..." autocomplete="off">
    </div>

    <select id="typeFilter" class="filters-select">
        <option value="all">Все типы</option>
        <option value="post">На пост</option>
        <option value="comment">На комментарий</option>
        <option value="user">На пользователя</option>
    </select>
</div>
<table class="admin-table" id="adminTable">
    <thead>
        <tr>
            <th>ID</th>
            <th>Тип</th>
            <th>Объект</th>
            <th>Отправитель</th>
            <th>Причина</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $i): ?>
            <tr data-id="<?= $i['id'] ?>" data-sender="<?= strtolower(htmlspecialchars($i['sender_name'] ?? '')) ?>"
                data-reason="<?= strtolower(htmlspecialchars($i['reason'] ?? '')) ?>"
                data-type="<?= htmlspecialchars($i['type'] ?? '') ?>">

                <td><?= $i['id'] ?></td>
                <td>
                    <span class="complaint-type type-<?= htmlspecialchars($i['type']) ?>">
                        <?= $i['type'] === 'post' ? 'Пост' : ($i['type'] === 'comment' ? 'Комментарий' : 'Пользователь') ?>
                    </span>
                </td>
                <td>
                    <?php if ($i['type'] === 'post'): ?>
                        <a href="../post_view.php?id=<?= $i['target_id'] ?>" class="user-link">Пост #<?= $i['target_id'] ?></a>
                    <?php elseif ($i['type'] === 'comment'): ?>
                        <a href="../post_view.php?id=<?= $i['post_id'] ?? 0 ?>#comment-<?= $i['target_id'] ?>"
                            class="user-link">Комм. #<?= $i['target_id'] ?></a>
                    <?php elseif ($i['type'] === 'user'): ?>
                        <a href="../profile.php?id=<?= $i['target_id'] ?>" class="user-link">Пользователь
                            #<?= $i['target_id'] ?></a>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="../profile.php?id=<?= $i['sender_id'] ?>" class="user-link">
                        <?= htmlspecialchars($i['sender_name']) ?>
                    </a>
                </td>
                <td class="reason-cell"><?= htmlspecialchars($i['reason']) ?></td>
                <td class="actions">
                    <button onclick="closeComplaint(<?= $i['id'] ?>)" class="close-btn">Закрыть</button>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if (empty($items)): ?>
    <p style="text-align: center; color: #666; margin-top: 30px; font-size: 1.1rem;">
        Нет открытых жалоб
    </p>
<?php endif; ?>

<script>
    async function closeComplaint(id) {
        if (!confirm('Закрыть эту жалобу?')) return;

        try {
            const response = await fetch('close_complaint.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id=' + encodeURIComponent(id)
            });

            const result = await response.json();

            if (result.success) {
                const row = document.querySelector(`tr[data-id="${id}"]`);
                if (row) row.remove();

                const remainingRows = document.querySelectorAll('#adminTable tbody tr');
                if (remainingRows.length === 0) {
                    document.querySelector('#adminTable tbody').innerHTML = `
                    <tr>
                        <td colspan="6" style="text-align:center; padding:20px; color:#666;">
                            Нет открытых жалоб
                        </td>
                    </tr>
                `;
                }
            } else {
                alert('Ошибка: ' + (result.error || 'Не удалось закрыть жалобу'));
            }
        } catch (e) {
            console.error(e);
            alert('Ошибка соединения');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('searchInput');
        const typeFilter = document.getElementById('typeFilter');
        const rows = document.querySelectorAll('#adminTable tbody tr');

        function filterTable() {
            const query = searchInput.value.trim().toLowerCase();
            const typeValue = typeFilter.value;

            rows.forEach(row => {
                const id = row.dataset.id || '';
                const sender = row.dataset.sender || '';
                const reason = row.dataset.reason || '';
                const type = row.dataset.type || '';

                const textMatch = query === '' ||
                    id.includes(query) ||
                    sender.includes(query) ||
                    reason.includes(query);

                const typeMatch = typeValue === 'all' || type === typeValue;

                row.style.display = (textMatch && typeMatch) ? '' : 'none';
            });
        }

        searchInput.addEventListener('input', filterTable);
        typeFilter.addEventListener('change', filterTable);

        filterTable();
    });
</script>