<?php
// Избранное: хранение id книг в $_SESSION, добавление и удаление через POST.
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['saved']) || !is_array($_SESSION['saved'])) {
    $_SESSION['saved'] = [];
}

// === ОБРАБОТКА POST (добавление/удаление) ===
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    auth_check_post();

    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $rawId = $_POST['id'] ?? '';
    $id = is_string($rawId)
        ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;

    if ($id === false) {
        http_response_code(400);
        exit('Некорректный идентификатор.');
    }

    // Проверяем, что книга существует в базе.
    $stmt = $pdo->prepare('SELECT id FROM books WHERE id = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        exit('Книга не найдена.');
    }

    if ($action === 'add') {
        // Не дублируем id.
        if (!in_array($id, $_SESSION['saved'], true)) {
            $_SESSION['saved'][] = $id;
        }
    } elseif ($action === 'remove') {
        $_SESSION['saved'] = array_values(array_filter($_SESSION['saved'], function ($v) use ($id) {
            return $v !== $id;
        }));
    } else {
        http_response_code(400);
        exit('Неизвестная операция.');
    }

    // POST → 303 → GET
    header('Location: saved.php', true, 303);
    exit;
}

// === ЧТЕНИЕ ИЗБРАННОГО ИЗ БД ===
$savedIds = array_values(array_filter($_SESSION['saved'], 'is_int'));
$savedBooks = [];

if (!empty($savedIds)) {
    $placeholders = implode(',', array_fill(0, count($savedIds), '?'));
    $stmt = $pdo->prepare("SELECT id, title, content, created_at, author FROM books WHERE id IN ($placeholders)");
    $stmt->execute($savedIds);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $byId = [];
    foreach ($rows as $row) {
        $byId[(int) $row['id']] = $row;
    }

    // Сохраняем порядок добавления и пропускаем удалённые книги.
    foreach ($savedIds as $sid) {
        if (isset($byId[$sid])) {
            $savedBooks[] = $byId[$sid];
        }
    }

    // Удалённые книги убираем из сессии.
    $_SESSION['saved'] = array_map('intval', array_column($savedBooks, 'id'));
}

require __DIR__ . '/includes/header.php';
?>

<h1>Избранное</h1>

<p>В избранном: <strong><?= count($savedBooks) ?></strong> книг.</p>

<?php if (empty($savedBooks)): ?>
    <p>Пока здесь нет сохранённых книг.</p>
    <p><a class="button" href="catalog.php">Перейти в каталог</a></p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($savedBooks as $item): ?>
            <article class="card">
                <span class="tag">Автор: <?= auth_e(trim((string) $item['author'])) ?></span>
                <h2><a href="detail.php?id=<?= (int) $item['id'] ?>"><?= auth_e($item['title']) ?></a></h2>
                <p class="meta"><time datetime="<?= auth_e(substr((string) $item['created_at'], 0, 10)) ?>"><?= auth_e($item['created_at']) ?></time></p>
                <p class="card-content"><?= auth_e($item['content']) ?></p>
                <div class="actions">
                    <a class="button" href="detail.php?id=<?= (int) $item['id'] ?>">Подробнее</a>
                    <form method="post" action="saved.php" style="display: inline;">
                        <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button type="submit">Убрать</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
