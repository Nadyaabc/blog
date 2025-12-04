<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Админ-панель</title>
    <link rel="stylesheet" href="css/admin-styles.css">
    <link rel="stylesheet" href="../css/common.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet">
    <script src="assets/admin.js" defer></script>
</head>

<body>

        <header>
            <div class="header-container">

                <div class="header-brand">
                    <a href="/itivp_kursach/home.php" class="logo-link">
                        <img src="../assets/logo.png" alt="Логотип" width="40" height="40">
                    </a>
                    <div class="brand-text">
                        <div class="site-name-header">Мой Блог</div>
                        <div class="tagline-header">Делись мыслями. Вдохновляй.</div>
                    </div>
                </div>

                <nav class="header-nav">
                    <ul>
                        <li class="search-item">
                            <form action="../search_users.php" method="GET" class="search-form">
                                <input type="text" name="q" placeholder="Поиск пользователей..." required>
                                <button type="submit">⟶</button>
                            </form>
                        </li>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                <a href="../admin/index.php" title="Админ-панель" class="admin-panel">
                                    <img src="../assets/admin-panel.png" alt="" width="25" height="25">
                                </a>
                            <?php endif; ?>
                            <li>
                                <a href="../edit_page.php" title="Настройки">
                                    <img src="../assets/settings.png" alt="" width="25" height="25">
                                </a>
                            </li>
                            <li>
                                <a href="../profile.php">
                                    <img src="../assets/user.png" alt="" width="25" height="25">
                                </a>
                            </li>
                            <li>
                                <a href="../logout.php" title="Выход">
                                    <img src="../assets/logout.png" alt="" width="25" height="25">
                                </a>
                            </li>
                        <?php else: ?>
                            <li><a href="../login.php" class="login-link">Войти</a></li>
                        <?php endif; ?>

                    </ul>
                </nav>

            </div>

    </header>