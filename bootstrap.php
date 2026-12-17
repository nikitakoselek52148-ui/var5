<?php
// Общие функции сайта: сессия, CSRF-токен, экранирование вывода.

// Старт сессии ДО любого вывода HTML.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF-токен: генерируется один раз при старте сессии.
if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Получить текущий CSRF-токен.
function auth_csrf(): string
{
    return $_SESSION['csrf'] ?? '';
}

// Проверить CSRF-токен из POST или заголовка X-CSRF-Token.
// Тип проверяется здесь, чтобы массив в поле не вызывал ошибку.
function auth_valid_csrf($token): bool
{
    if (!is_string($token) || $token === '') {
        return false;
    }
    return hash_equals(auth_csrf(), $token);
}

// Экранирование HTML (короткое имя).
function auth_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Проверка метода POST и CSRF. Если ошибка — код 405/403 и выход.
function auth_check_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        exit('Используйте форму с методом POST.');
    }
    if (!auth_valid_csrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Токен формы устарел. Вернитесь на страницу, обновите её и повторите действие.');
    }
}
