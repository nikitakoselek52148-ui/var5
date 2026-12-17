<?php
// Данные о книгах из базы и функции статистики (вариант 5, поле author).
require_once __DIR__ . '/../config.php';

$stmt = $pdo->query('SELECT id, title, content, created_at, author FROM books ORDER BY id DESC');
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Количество книг и средняя длина заглавия.
function getBooksStats(array $books): array
{
    $count = count($books);
    $totalLength = 0;
    foreach ($books as $item) {
        $totalLength += mb_strlen($item['title'], 'UTF-8');
    }
    $avgLength = $count > 0 ? round($totalLength / $count, 1) : 0;
    return [
        'count' => $count,
        'avgTitleLength' => $avgLength,
    ];
}

// Нормализация имени автора: внешние пробелы удаляются.
function normalizeAuthor(string $author): string
{
    return trim($author);
}

// Особенность варианта 5: количество книг каждого автора.
// Внешние пробелы в имени игнорируются: « Ольга Полякова » и «Ольга Полякова»
// считаются одним автором. Пустые имена пропускаются.
// Результат отсортирован: по убыванию количества, затем по имени.
function getAuthorStats(array $books): array
{
    $counts = [];
    foreach ($books as $item) {
        $author = normalizeAuthor((string) ($item['author'] ?? ''));
        if ($author === '') {
            continue;
        }
        if (!isset($counts[$author])) {
            $counts[$author] = 0;
        }
        $counts[$author]++;
    }

    uksort($counts, function ($a, $b) use ($counts) {
        if ($counts[$a] !== $counts[$b]) {
            return $counts[$b] <=> $counts[$a];
        }
        return strcmp($a, $b);
    });

    return $counts;
}

// Количество книг выбранного автора (для изменения на защите).
function countBooksByAuthor(array $books, string $author): int
{
    $needle = normalizeAuthor($author);
    if ($needle === '') {
        return 0;
    }
    $count = 0;
    foreach ($books as $item) {
        if (normalizeAuthor((string) ($item['author'] ?? '')) === $needle) {
            $count++;
        }
    }
    return $count;
}
