<?php
// Личный профиль: только для вошедшего пользователя.
require_once __DIR__ . '/auth.php';

$user = auth_require_user();

// Страница профиля не должна кешироваться браузером.
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

require __DIR__ . '/includes/header.php';
?>

<h1>Личный профиль</h1>

<table>
    <tr>
        <th scope="row">Имя</th>
        <td><?= auth_e($user['name']) ?></td>
    </tr>
    <tr>
        <th scope="row">Email</th>
        <td><?= auth_e($user['email']) ?></td>
    </tr>
    <tr>
        <th scope="row">Роль</th>
        <td><?= auth_e($user['role']) ?></td>
    </tr>
</table>

<p><a href="saved.php">Избранное</a></p>
<?php if ($user['role'] === 'admin'): ?>
    <p><a class="button" href="admin.php">Перейти к управлению книгами</a></p>
<?php endif; ?>

<form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">
    <button type="submit">Выйти</button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
