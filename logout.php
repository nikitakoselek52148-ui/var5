<?php
// Выход: только POST с CSRF-токеном, затем очистка и уничтожение сессии.
require_once __DIR__ . '/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Используйте форму с методом POST.');
}

if (!auth_valid_csrf($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Токен формы устарел. Вернитесь на страницу, обновите её и повторите действие.');
}

// Очищаем сессию.
$_SESSION = [];

// Уничтожаем cookie сессии.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

// POST → 303 → GET
header('Location: login.php', true, 303);
exit;
