<?php
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Пользователи</h2>
<div class="filters-bar">
    <div class="filters-search">
        <input type="text" id="searchInput" placeholder="Поиск..." autocomplete="off">
    </div>

    <select id="roleFilter"  class="filters-select">
        <option value="all">Все роли</option>
        <option value="user">user</option>
        <option value="admin">admin</option>
    </select>

    <select id="statusFilter"  class="filters-select">
        <option value="all">Все статусы</option>
        <option value="active">Активные</option>
        <option value="banned">Заблокированные</option>
    </select>
</div>
<table class="admin-table" id="adminTable">
    <tr>
        <th>ID</th>
        <th>Аватар</th>
        <th>Логин</th>
        <th>Email</th>
        <th>Роль</th>
        <th>Статус</th>
        <th>Действия</th>
    </tr>

<?php foreach ($users as $u): ?>
<tr data-id="<?= $u['id'] ?>"
                data-username="<?= strtolower(htmlspecialchars($u['username'] ?? '')) ?>"
                data-email="<?= strtolower(htmlspecialchars($u['email'] ?? '')) ?>"
                data-role="<?= htmlspecialchars($u['role'] ?? 'user') ?>"
                data-banned="<?= $u['banned'] ? '1' : '0' ?>">
    <td><?= $u['id'] ?></td>
    <td><img  src="<?= htmlspecialchars($u['avatar_url'] ?? '/itivp_kursach/uploads/avatars/default.png') ?>" class="user-ava"></td>
    <td>
    <a class="user-link" href="../profile.php?id=<?= $u['id'] ?>">
        <?= htmlspecialchars($u['username']) ?>
    </a>
</td>

    <td><?= htmlspecialchars($u['email']) ?></td>
    <td><?= $u['role'] ?></td>
    <td class="status"><?= $u['banned'] ? "Заблокирован" : "Активен" ?></td>
    <td>
        <?php if ($u['banned']): ?>
            <button onclick="unbanUser(<?= $u['id'] ?>)" class="unban-btn">Разблокировать</button>
        <?php else: ?>
            <button onclick="openBanModal(<?= $u['id'] ?>)"class="ban-btn">Бан</button>
        <?php endif; ?>
         <a class="user-stats-link" href="index.php?page=user_stats&id=<?= $u['id'] ?>">
        Статистика
    </a>
    </td>
    
</tr>
<?php endforeach; ?>
</table>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchInput');
    const roleFilter = document.getElementById('roleFilter');
    const statusFilter = document.getElementById('statusFilter');
    const rows = document.querySelectorAll('#adminTable tbody tr');

    function filterTable() {
        const query = searchInput.value.trim().toLowerCase();
        const roleValue = roleFilter.value;
        const statusValue = statusFilter.value;

        rows.forEach(row => {
            const id = row.dataset.id || '';
            const username = row.dataset.username || '';
            const email = row.dataset.email || '';
            const role = row.dataset.role || 'user';
            const isBanned = row.dataset.banned === '1';

            const textMatch = query === '' ||
                id.includes(query) ||
                username.includes(query) ||
                email.includes(query);

            const roleMatch = roleValue === 'all' || role === roleValue;

            const statusMatch = statusValue === 'all' ||
                (statusValue === 'active' && !isBanned) ||
                (statusValue === 'banned' && isBanned);

            row.style.display = (textMatch && roleMatch && statusMatch) ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', filterTable);
    roleFilter.addEventListener('change', filterTable);
    statusFilter.addEventListener('change', filterTable);

    filterTable();
});
</script>