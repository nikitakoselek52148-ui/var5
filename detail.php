<?php
// Страница подробностей книги: чтение по id, экранирование, избранное.
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config.php';

// Инициализация избранного в сессии.
if (!isset($_SESSION['saved']) || !is_array($_SESSION['saved'])) {
    $_SESSION['saved'] = [];
}

$rawId = $_GET['id'] ?? '';

if (!is_string($rawId)) {
    http_response_code(400);
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>Ошибка</title><link rel="stylesheet" href="styles.css"></head><body><main id="main">';
    echo '<h1>Некорректный идентификатор</h1><p>Параметр id должен быть числом.</p>';
    echo '<p><a href="catalog.php">← Вернуться в каталог</a></p></main></body></html>';
    exit;
}

$id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>Ошибка</title><link rel="stylesheet" href="styles.css"></head><body><main id="main">';
    echo '<h1>Некорректный идентификатор</h1><p>Идентификатор должен быть целым положительным числом.</p>';
    echo '<p><a href="catalog.php">← Вернуться в каталог</a></p></main></body></html>';
    exit;
}

$stmt = $pdo->prepare('SELECT id, title, content, created_at, author FROM books WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>Книга не найдена</title><link rel="stylesheet" href="styles.css"></head><body><main id="main">';
    echo '<h1>Книга не найдена</h1><p>Запись с таким идентификатором отсутствует.</p>';
    echo '<p><a href="catalog.php">← Вернуться в каталог</a></p></main></body></html>';
    exit;
}

$inSaved = in_array((int) $item['id'], $_SESSION['saved'], true);

require __DIR__ . '/includes/header.php';
?>

<p><a href="catalog.php">← Вернуться в каталог</a></p>

<article class="prose">
    <h1><?= auth_e($item['title']) ?></h1>
    <p class="meta"><time datetime="<?= auth_e(substr((string) $item['created_at'], 0, 10)) ?>"><?= auth_e($item['created_at']) ?></time></p>
    <p><span class="tag">Автор: <?= auth_e(trim((string) $item['author'])) ?></span></p>
    <p><?= nl2br(auth_e($item['content'])) ?></p>
</article>

<form method="post" action="saved.php">
    <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">
    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
    <?php if ($inSaved): ?>
        <input type="hidden" name="action" value="remove">
        <button type="submit">Убрать из избранного</button>
    <?php else: ?>
        <input type="hidden" name="action" value="add">
        <button type="submit">Отложить книгу</button>
    <?php endif; ?>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
