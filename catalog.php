<?php
// Каталог книг: поиск по заглавию, фильтр по автору (подстрока), сортировка и пагинация.
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config.php';

// Белый список сортировок: в SQL подставляется только готовое выражение.
$allowedSorts = [
    'new'   => 'created_at DESC, id DESC',
    'old'   => 'created_at ASC, id ASC',
    'title' => 'title ASC, id ASC',
];

// По варианту 5 на странице показываются 3 записи.
$perPage = 3;

// === ЧТЕНИЕ ПАРАМЕТРОВ ===
$rawQ = $_GET['q'] ?? '';
$rawAuthor = $_GET['author'] ?? '';
$rawSort = $_GET['sort'] ?? '';
$rawPage = $_GET['page'] ?? '';

// === ПРОВЕРКИ ДО ВЫВОДА HTML ===
$errors = [];

if (!is_string($rawQ)) {
    http_response_code(400);
    $errors[] = 'Параметр поиска должен быть строкой.';
} elseif (mb_strlen($rawQ, 'UTF-8') > 100) {
    http_response_code(400);
    $errors[] = 'Поисковый запрос не должен превышать 100 символов.';
}

if (!is_string($rawAuthor)) {
    http_response_code(400);
    $errors[] = 'Параметр автора должен быть строкой.';
} elseif (mb_strlen($rawAuthor, 'UTF-8') > 80) {
    http_response_code(400);
    $errors[] = 'Значение фильтра по автору не должно превышать 80 символов.';
}

if (!is_string($rawSort)) {
    http_response_code(400);
    $errors[] = 'Параметр сортировки должен быть строкой.';
} elseif ($rawSort !== '' && !isset($allowedSorts[$rawSort])) {
    http_response_code(400);
    $errors[] = 'Недопустимое значение сортировки. Допустимые: new, old, title.';
}

$page = null;
if ($rawPage !== '') {
    $page = is_string($rawPage)
        ? filter_var($rawPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    if ($page === false) {
        http_response_code(400);
        $errors[] = 'Номер страницы должен быть целым положительным числом.';
    }
}

if (!empty($errors)) {
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>Ошибка запроса</title><link rel="stylesheet" href="styles.css"></head><body><main id="main">';
    echo '<h1>Ошибка запроса</h1><div class="error">';
    foreach ($errors as $e) {
        echo '<p>' . htmlspecialchars($e) . '</p>';
    }
    echo '</div>';
    echo '<p><a href="catalog.php">Вернуться в каталог</a></p>';
    echo '</main></body></html>';
    exit;
}

// Нормализация значений.
$q = trim($rawQ);
$author = trim($rawAuthor);
$sort = $rawSort !== '' ? $rawSort : 'new';
if ($page === null) {
    $page = 1;
}

// === ПОСТРОЕНИЕ SQL-ЗАПРОСА ===
$sql = 'SELECT id, title, content, created_at, author FROM books WHERE 1=1';
$countSql = 'SELECT COUNT(*) AS cnt FROM books WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql .= ' AND title LIKE ?';
    $countSql .= ' AND title LIKE ?';
    $params[] = '%' . $q . '%';
}

// Фильтр по автору — поиск подстроки в поле author.
if ($author !== '') {
    $sql .= ' AND author LIKE ?';
    $countSql .= ' AND author LIKE ?';
    $params[] = '%' . $author . '%';
}

// Сортировка — только из белого списка.
$sql .= ' ORDER BY ' . $allowedSorts[$sort];

// === ПОДСЧЁТ ОБЩЕГО КОЛИЧЕСТВА ===
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalCount = (int) $countStmt->fetchColumn();

// === ПАГИНАЦИЯ ===
$totalPages = max(1, (int) ceil($totalCount / $perPage));

// Завышенный номер страницы переводим на последнюю.
if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// LIMIT и OFFSET — только целые числа.
$sql .= ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === ССЫЛКИ ПАГИНАЦИИ ===
$baseUrl = 'catalog.php';
$queryParts = [];
if ($q !== '') {
    $queryParts['q'] = $q;
}
if ($author !== '') {
    $queryParts['author'] = $author;
}
if ($sort !== 'new') {
    $queryParts['sort'] = $sort;
}

function buildPageUrl(string $baseUrl, array $baseParts, int $p): string
{
    $parts = $baseParts;
    $parts['page'] = $p;
    return $baseUrl . '?' . http_build_query($parts, '', '&amp;', PHP_QUERY_RFC3986);
}

$sortLabels = [
    'new' => 'Сначала новые',
    'old' => 'Сначала старые',
    'title' => 'По названию',
];

// === ВЫВОД СТРАНИЦЫ ===
require __DIR__ . '/includes/header.php';
?>

<h1>Книги</h1>

<?php if ($q !== '' || $author !== ''): ?>
    <p>Найдено книг: <strong><?= $totalCount ?></strong></p>
    <?php if ($q !== ''): ?>
        <p>Поиск: <strong><?= auth_e($q) ?></strong></p>
    <?php endif; ?>
    <?php if ($author !== ''): ?>
        <p>Автор: <strong><?= auth_e($author) ?></strong></p>
    <?php endif; ?>
<?php else: ?>
    <p>Всего книг: <strong><?= $totalCount ?></strong></p>
<?php endif; ?>

<form class="filters" method="get" action="catalog.php">
    <label>Поиск по заглавию
        <input type="search" name="q" maxlength="100" placeholder="Слово в заглавии" value="<?= auth_e($q) ?>">
    </label>
    <label>Автор
        <input type="text" name="author" maxlength="80" placeholder="Часть имени автора" value="<?= auth_e($author) ?>">
    </label>
    <label>Порядок
        <select name="sort">
            <?php foreach ($sortLabels as $key => $label): ?>
                <option value="<?= auth_e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= auth_e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Найти</button>
    <a href="catalog.php">Сбросить</a>
</form>

<?php if (empty($books)): ?>
    <p>Ничего не найдено. Попробуйте изменить параметры поиска.</p>
<?php else: ?>
    <p class="meta" aria-live="polite">
        Видимых карточек: <strong id="card-count">0</strong>
        <button type="button" id="toggle-descriptions" aria-pressed="true" style="margin-left: 12px;">Скрыть описания</button>
    </p>

    <div class="grid" id="books-grid">
        <?php foreach ($books as $item): ?>
            <article class="card">
                <span class="tag">Автор: <?= auth_e(trim((string) $item['author'])) ?></span>
                <h2><a href="detail.php?id=<?= (int) $item['id'] ?>"><?= auth_e($item['title']) ?></a></h2>
                <p class="meta"><time datetime="<?= auth_e(substr((string) $item['created_at'], 0, 10)) ?>"><?= auth_e($item['created_at']) ?></time></p>
                <p class="card-content"><?= auth_e($item['content']) ?></p>
                <a class="button" href="detail.php?id=<?= (int) $item['id'] ?>">Подробнее</a>
            </article>
        <?php endforeach; ?>
    </div>

    <script src="catalog.js" defer></script>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Навигация по страницам">
            <?php if ($page > 1): ?>
                <a href="<?= buildPageUrl($baseUrl, $queryParts, $page - 1) ?>" aria-label="Предыдущая страница">← Назад</a>
            <?php else: ?>
                <span class="disabled">← Назад</span>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === $page): ?>
                    <strong aria-current="page"><?= $p ?></strong>
                <?php else: ?>
                    <a href="<?= buildPageUrl($baseUrl, $queryParts, $p) ?>"><?= $p ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= buildPageUrl($baseUrl, $queryParts, $page + 1) ?>" aria-label="Следующая страница">Вперёд →</a>
            <?php else: ?>
                <span class="disabled">Вперёд →</span>
            <?php endif; ?>
        </nav>
        <p>Страница <?= $page ?> из <?= $totalPages ?></p>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
