<?php
// Общие переменные шаблона и шапка сайта.
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config.php';

$siteTitle = 'Учебная библиотека';
$siteSubtitle = 'Книжная полка';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');

// Счётчик избранного из сессии.
$savedCount = 0;
if (isset($_SESSION['saved']) && is_array($_SESSION['saved'])) {
    $savedCount = count($_SESSION['saved']);
}

// Текущий пользователь (null для гостя) — без редиректа.
$currentUser = null;
if (isset($_SESSION['user_id']) && is_int($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= auth_e($siteTitle) ?> — <?= auth_e($siteSubtitle) ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<a class="skip" href="#main">К содержимому</a>
<header>
    <a class="brand" href="index.php"><?= auth_e($siteTitle) ?></a>
    <nav aria-label="Основная навигация">
        <a href="index.php" <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>Главная</a>
        <a href="catalog.php" <?= $currentPage === 'catalog.php' ? 'aria-current="page"' : '' ?>>Книги</a>
        <a href="contacts.php" <?= $currentPage === 'contacts.php' ? 'aria-current="page"' : '' ?>>Контакты</a>
        <a href="saved.php" <?= $currentPage === 'saved.php' ? 'aria-current="page"' : '' ?>>Избранное<?= $savedCount > 0 ? ' (' . $savedCount . ')' : '' ?></a>
        <a href="api-app.php" <?= $currentPage === 'api-app.php' ? 'aria-current="page"' : '' ?>>Книги без перезагрузки</a>
        <?php if ($currentUser !== null): ?>
            <a href="profile.php" <?= $currentPage === 'profile.php' ? 'aria-current="page"' : '' ?>>Профиль</a>
        <?php else: ?>
            <a href="login.php" <?= $currentPage === 'login.php' ? 'aria-current="page"' : '' ?>>Вход</a>
        <?php endif; ?>
        <a href="admin.php" <?= $currentPage === 'admin.php' ? 'aria-current="page"' : '' ?>>Управление</a>
    </nav>
</header>
<main id="main">
