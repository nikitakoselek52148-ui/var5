<?php
// Регистрация пользователя: проверка полей, хеширование пароля, роль user.
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config.php';

$errors = [];
$name = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    auth_check_post();

    $rawName = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $rawEmail = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $rawPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $rawConfirmation = is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : '';

    // Значения для возврата в форму (пароль в форму не возвращается).
    $name = $rawName;
    $email = $rawEmail;

    $nameLength = mb_strlen($rawName, 'UTF-8');
    if ($nameLength < 2 || $nameLength > 80) {
        $errors[] = 'Имя должно содержать от 2 до 80 символов.';
    }

    if ($rawEmail === '') {
        $errors[] = 'Введите email.';
    } elseif (!filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный формат email.';
    } elseif (mb_strlen($rawEmail, 'UTF-8') > 191) {
        $errors[] = 'Email слишком длинный (максимум 191 символ).';
    }

    // Пароль: 12–72 БАЙТА (не символов).
    $passwordBytes = strlen($rawPassword);
    if ($passwordBytes < 12 || $passwordBytes > 72) {
        $errors[] = 'Пароль должен содержать от 12 до 72 байт. Сейчас: ' . $passwordBytes . ' байт.';
    }

    if ($rawPassword !== $rawConfirmation) {
        $errors[] = 'Пароли не совпадают.';
    }

    if (empty($errors)) {
        try {
            $hash = password_hash($rawPassword, PASSWORD_DEFAULT);

            // Роль ВСЕГДА 'user': поле role из формы не читается.
            $role = 'user';

            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $rawEmail, $hash, $role]);

            // POST → 303 → GET
            header('Location: register.php?saved=1', true, 303);
            exit;
        } catch (PDOException $e) {
            // SQLSTATE 23000 — нарушение уникальности email.
            if ((string) $e->getCode() === '23000') {
                $errors[] = 'Этот email уже зарегистрирован. Войдите или используйте другой адрес.';
            } else {
                error_log((string) $e);
                $errors[] = 'Ошибка при регистрации. Попробуйте позже.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<h1>Регистрация</h1>

<?php if (isset($_GET['saved'])): ?>
    <p class="success">Учётная запись создана. Теперь можно <a href="login.php">войти</a>.</p>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="error">
        <strong>Ошибки:</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= auth_e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="form" method="post" action="register.php">
    <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">

    <label>Имя
        <input name="name" required minlength="2" maxlength="80" autocomplete="name" value="<?= auth_e($name) ?>">
    </label>

    <label>Email
        <input type="email" name="email" required maxlength="191" autocomplete="email" value="<?= auth_e($email) ?>">
        <small>Email используется для входа.</small>
    </label>

    <label>Пароль
        <input type="password" name="password" required autocomplete="new-password" aria-describedby="password-hint">
    </label>
    <p id="password-hint">12–72 байта. Для первой проверки используйте латинские буквы и цифры.</p>

    <label>Повтор пароля
        <input type="password" name="confirmation" required autocomplete="new-password">
    </label>

    <button type="submit">Зарегистрироваться</button>
</form>

<p><a href="login.php">Уже есть учётная запись</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>
