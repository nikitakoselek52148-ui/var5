<?php
// Вход: проверка пароля через password_verify, обновление id сессии.
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config.php';

// Уже вошедшему пользователю сразу показываем профиль.
if (isset($_SESSION['user_id']) && is_int($_SESSION['user_id'])) {
    header('Location: profile.php', true, 303);
    exit;
}

$errors = [];
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    auth_check_post();

    $rawEmail = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $rawPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $email = $rawEmail;

    $stmt = $pdo->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ?');
    $stmt->execute([$rawEmail]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Одинаковое сообщение для неверного пароля и неизвестного email.
    $genericError = 'Неверный email или пароль.';

    if (!$user) {
        $errors[] = $genericError;
    } elseif (!password_verify($rawPassword, $user['password_hash'])) {
        $errors[] = $genericError;
    } else {
        // Защита от session fixation: новый id сессии после входа.
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];

        // POST → 303 → GET
        header('Location: profile.php', true, 303);
        exit;
    }
}

require __DIR__ . '/includes/header.php';
?>

<h1>Вход</h1>

<?php if (!empty($errors)): ?>
    <div class="error">
        <strong>Ошибка входа:</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= auth_e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="form" method="post" action="login.php">
    <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">

    <label>Email
        <input type="email" name="email" required maxlength="191" autocomplete="username" value="<?= auth_e($email) ?>">
    </label>

    <label>Пароль
        <input type="password" name="password" required autocomplete="current-password">
    </label>

    <button type="submit">Войти</button>
</form>

<p><a href="register.php">Создать учётную запись</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>
