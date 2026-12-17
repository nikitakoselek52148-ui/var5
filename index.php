<?php
// Главная страница: последние три книги, статистика и количество книг каждого автора.
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/books-data.php';

$stats = getBooksStats($books);
$authorStats = getAuthorStats($books);

// Последние три записи: список отсортирован по id DESC (сначала новые).
$latestBooks = array_slice($books, 0, 3);
?>

<section class="hero">
    <h1>Учебная библиотека</h1>
    <p>Учебные издания, художественная литература и книги для самостоятельной работы.</p>
    <a class="button" href="catalog.php">Открыть каталог книг</a>
</section>

<h2>Последние обновления</h2>

<div class="grid">
    <?php foreach ($latestBooks as $item): ?>
        <article class="card">
            <span class="tag">Автор: <?= auth_e(trim((string) $item['author'])) ?></span>
            <h2><a href="detail.php?id=<?= (int) $item['id'] ?>"><?= auth_e($item['title']) ?></a></h2>
            <p class="meta"><time datetime="<?= auth_e(substr((string) $item['created_at'], 0, 10)) ?>"><?= auth_e($item['created_at']) ?></time></p>
            <p class="card-content"><?= auth_e($item['content']) ?></p>
            <a class="button" href="detail.php?id=<?= (int) $item['id'] ?>">Подробнее</a>
        </article>
    <?php endforeach; ?>
    <?php if (empty($latestBooks)): ?>
        <p>Книг пока нет. Добавьте первую запись в разделе «Управление».</p>
    <?php endif; ?>
</div>

<h2>Статистика</h2>
<p>Всего книг: <strong><?= $stats['count'] ?></strong></p>
<p>Средняя длина заглавия: <strong><?= auth_e((string) $stats['avgTitleLength']) ?></strong> символов</p>

<h2>Количество книг по авторам</h2>
<?php if (empty($authorStats)): ?>
    <p>Пока нет книг для расчёта статистики по авторам.</p>
<?php else: ?>
    <ul>
        <?php foreach ($authorStats as $author => $count): ?>
            <li><strong><?= auth_e($author) ?></strong>: <?= $count ?> книг</li>
        <?php endforeach; ?>
    </ul>
    <p class="meta">Внешние пробелы в имени автора не учитываются: « Ольга Полякова » и «Ольга Полякова» считаются одним автором.</p>
<?php endif; ?>

<h2>О проекте</h2>
<p>«Учебная библиотека» — учебный сайт варианта 5 расчётно-графической работы. Все книги, авторы и контакты вымышлены.</p>

<?php require __DIR__ . '/includes/footer.php'; ?>
