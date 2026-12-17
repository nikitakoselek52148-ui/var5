<?php
// API для fetch: чтение списка книг (GET), добавление и удаление (POST, только admin).
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reply(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

try {
    require_once __DIR__ . '/auth.php';

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $currentUser = auth_user();

    // GET — читаем все книги (доступно всем, в том числе гостям).
    if ($method === 'GET') {
        $books = $pdo->query('SELECT id, title, content, created_at, author FROM books ORDER BY id DESC')
            ->fetchAll(PDO::FETCH_ASSOC);
        reply([
            'books' => $books,
            'csrf' => ($currentUser !== null && $currentUser['role'] === 'admin')
                ? auth_csrf()
                : null,
        ]);
    }

    // Только GET и POST разрешены.
    if ($method !== 'POST') {
        header('Allow: GET, POST');
        reply(['error' => 'Метод не поддерживается.'], 405);
    }

    // === ЗАЩИТА ИЗМЕНЯЮЩИХ ОПЕРАЦИЙ ===
    if ($currentUser === null) {
        reply(['error' => 'Сначала войдите в систему.'], 401);
    }
    if (($currentUser['role'] ?? '') !== 'admin') {
        reply(['error' => 'Недостаточно прав. Изменять книги может только администратор.'], 403);
    }
    if (!auth_valid_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        reply(['error' => 'Обновите список и повторите действие: неверный токен.'], 403);
    }

    // Проверка Content-Type.
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type !== 'application/json') {
        reply(['error' => 'Ожидается application/json.'], 415);
    }

    // Чтение JSON.
    try {
        $data = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        reply(['error' => 'Некорректный JSON.'], 400);
    }

    if (!is_array($data) || !isset($data['action']) || !is_string($data['action'])) {
        reply(['error' => 'Укажите операцию action.'], 400);
    }

    // CREATE
    if ($data['action'] === 'create') {
        $title = is_string($data['title'] ?? null) ? trim($data['title']) : '';
        $content = is_string($data['content'] ?? null) ? trim($data['content']) : '';
        $author = is_string($data['author'] ?? null) ? trim($data['author']) : '';

        $titleLength = mb_strlen($title, 'UTF-8');
        if ($titleLength < 3 || $titleLength > 120) {
            reply(['error' => 'Название должно содержать от 3 до 120 символов.'], 422);
        }
        $contentLength = mb_strlen($content, 'UTF-8');
        if ($contentLength < 20 || $contentLength > 3000) {
            reply(['error' => 'Описание должно содержать от 20 до 3000 символов.'], 422);
        }
        $authorLength = mb_strlen($author, 'UTF-8');
        if ($authorLength < 2 || $authorLength > 80) {
            reply(['error' => 'Автор должен содержать от 2 до 80 символов.'], 422);
        }

        $stmt = $pdo->prepare('INSERT INTO books (title, content, author) VALUES (?, ?, ?)');
        $stmt->execute([$title, $content, $author]);
        $newId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare('SELECT id, title, content, created_at, author FROM books WHERE id = ?');
        $stmt->execute([$newId]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        reply(['item' => $item], 201);
    }

    // DELETE
    if ($data['action'] === 'delete') {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            reply(['error' => 'Некорректный идентификатор.'], 422);
        }
        $stmt = $pdo->prepare('DELETE FROM books WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            reply(['error' => 'Книга не найдена. Обновите список.'], 404);
        }
        reply(['deleted' => $id]);
    }

    reply(['error' => 'Неизвестная операция.'], 400);
} catch (Throwable $e) {
    error_log((string) $e);
    reply(['error' => 'Ошибка сервера. Проверьте журнал PHP.'], 500);
}
