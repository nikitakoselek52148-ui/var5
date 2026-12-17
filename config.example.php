<?php
// Пример файла подключения к базе данных.
// Скопируйте его в config.php и укажите свои логин и пароль MySQL.
// Настоящий config.php в репозиторий не попадает (см. .gitignore).

$pdo = new PDO(
    'mysql:host=localhost;dbname=variant_05;charset=utf8mb4',
    'root',
    'ВАШ_ПАРОЛЬ',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
