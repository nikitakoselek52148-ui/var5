<?php
// API: список книг в формате JSON без HTML (ЛР 2.2).
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
ini_set('display_errors', '0');

try {
    require __DIR__ . '/includes/books-data.php';

    $response = [
        'status' => 'ok',
        'count' => count($books),
        'items' => $books,
    ];

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo json_encode(
        ['status' => 'error', 'error' => 'Не удалось получить список книг.'],
        JSON_UNESCAPED_UNICODE
    );
}
