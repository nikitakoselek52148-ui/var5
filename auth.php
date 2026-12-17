<?php
// Аутентификация: текущий пользователь и требование входа.
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config.php';

// Получить текущего пользователя из базы (null для гостя).
function auth_user(): ?array
{
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id) || $id < 1) {
        return null;
    }
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return $user ?: null;
}

// Требовать вошедшего пользователя. Гость получает редирект 303 на вход.
function auth_require_user(): array
{
    $user = auth_user();
    if ($user === null) {
        header('Location: login.php', true, 303);
        exit;
    }
    return $user;
}
