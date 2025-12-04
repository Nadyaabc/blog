<?php
$users = $pdo->query("
    SELECT u.id, u.username, u.email, u.banned, b.reason, b.until
    FROM users u
    LEFT JOIN bans b ON u.id = b.user_id

    ORDER BY u.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>
<h2>Блокировки</h2>

<div class="filters-bar">
    <div class="filters-search">
        <input type="text" id="searchInput" placeholder="Поиск..." autocomplete="off">
    </div>

    <select id="banFilter" class="filters-select"   >
        <option value="all">Все пользователи</option>
        <option value="active">Только активные</option>
        <option value="banned">Только заблокированные</option>
        <option value="temp">Временный бан</option>
        <option value="perm">Перманентный бан</option>
    </select>
</div>

<table class="admin-table" id="adminTable">
    <thead>
        <tr>
            <th>ID</th>
            <th>Пользователь</th>
            <th>E-mail</th>
            <th>Статус</th>
            <th>Причина</th>
            <th>До</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $u): ?>
            <tr class="<?= $u['banned'] ? 'banned-row' : '' ?>" data-id="<?= $u['id'] ?>"
                data-username="<?= strtolower(htmlspecialchars($u['username'] ?? '')) ?>"
                data-email="<?= strtolower(htmlspecialchars($u['email'] ?? '')) ?>"
                data-reason="<?= strtolower(htmlspecialchars($u['reason'] ?? '')) ?>"
                data-until="<?= strtolower(htmlspecialchars($u['until'] ?? '')) ?>"
                data-banned="<?= $u['banned'] ? '1' : '0' ?>"
                data-has-until="<?= (!empty($u['until']) && $u['banned']) ? '1' : '0' ?>">

                <td><?= $u['id'] ?></td>
                <td><?= htmlspecialchars($u['username'] ?? '—') ?></td>
                <td><?= htmlspecialchars($u['email'] ?? '—') ?></td>

                <td>
                    <?php if ($u['banned']): ?>
                        <span>Заблокирован</span>
                    <?php else: ?>
                        <span>Активен</span>
                    <?php endif; ?>
                </td>

                <td><?= $u['banned'] && $u['reason'] ? htmlspecialchars($u['reason']) : '—' ?></td>
                <td><?= $u['banned'] && $u['until'] ? htmlspecialchars($u['until']) : '—' ?></td>

                <td class="actions">
                    <?php if (!$u['banned']): ?>
                        <button onclick="openBanModal(<?= $u['id'] ?>)" class="ban-btn">Бан</button>
                    <?php else: ?>
                        <button
                            onclick='openBanModal(<?= $u["id"] ?>, <?= json_encode($u["reason"] ?? "") ?>, <?= json_encode($u["until"] ?? "") ?>)'
                            class="edit-btn">
                            Редактировать
                        </button>
                        <button onclick="unbanUser(<?= $u['id'] ?>)" class="unban-btn">Разблокировать</button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('searchInput');
        const banFilter = document.getElementById('banFilter');
        const rows = document.querySelectorAll('#adminTable tbody tr');

        function filterTable() {
            const query = searchInput.value.trim().toLowerCase();
            const filterValue = banFilter.value;

            rows.forEach(row => {
                const id = row.dataset.id || '';
                const username = row.dataset.username || '';
                const email = row.dataset.email || '';
                const description = row.dataset.reason || '';
                const until = row.dataset.until || '';
                const isBanned = row.dataset.banned === '1';
                const hasUntil = row.dataset.hasUntil === '1';

                const textMatch =
                    id.includes(query) ||
                    username.includes(query) ||
                    email.includes(query) ||
                    description.includes(query) ||
                    until.includes(query) ||

                    query === '';

                let banMatch = true;
                if (filterValue === 'active') banMatch = !isBanned;
                if (filterValue === 'banned') banMatch = isBanned;
                if (filterValue === 'temp') banMatch = isBanned && hasUntil;
                if (filterValue === 'perm') banMatch = isBanned && !hasUntil;

                row.style.display = (textMatch && banMatch) ? '' : 'none';
            });
        }

        searchInput.addEventListener('input', filterTable);
        banFilter.addEventListener('change', filterTable);

        filterTable();
    });
</script>