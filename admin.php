<?php
// Управление книгами (CRUD): доступно только администратору.
require_once __DIR__ . '/access.php';
auth_require_admin();

// Состояние формы.
$errors = [];
$id = 0;
$title = '';
$content = '';
$author = '';
$editing = false;

// === ОБРАБОТКА POST ===
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // Проверка метода POST и CSRF выполняется до чтения полей.
    auth_check_post();

    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $rawId = $_POST['id'] ?? '';
    $rawTitle = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
    $rawContent = is_string($_POST['content'] ?? null) ? trim($_POST['content']) : '';
    $rawAuthor = is_string($_POST['author'] ?? null) ? trim($_POST['author']) : '';

    $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $editing = ($action === 'update');

    $title = $rawTitle;
    $content = $rawContent;
    $author = $rawAuthor;

    if (!in_array($action, ['create', 'update', 'delete'], true)) {
        $errors[] = 'Неизвестная операция.';
    }

    if (in_array($action, ['update', 'delete'], true)) {
        if ($id === false) {
            $errors[] = 'Некорректный идентификатор книги.';
        } else {
            $stmt = $pdo->prepare('SELECT id, title FROM books WHERE id = ?');
            $stmt->execute([$id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                http_response_code(404);
                $errors[] = 'Книга не найдена. Возможно, она уже удалена.';
            }
        }
    }

    if (in_array($action, ['create', 'update'], true) && empty($errors)) {
        $titleLength = mb_strlen($title, 'UTF-8');
        if ($titleLength < 3 || $titleLength > 120) {
            $errors[] = 'Название должно содержать от 3 до 120 символов (сейчас: ' . $titleLength . ').';
        }

        $contentLength = mb_strlen($content, 'UTF-8');
        if ($contentLength < 20 || $contentLength > 3000) {
            $errors[] = 'Описание должно содержать от 20 до 3000 символов (сейчас: ' . $contentLength . ').';
        }

        $authorLength = mb_strlen($author, 'UTF-8');
        if ($authorLength < 2 || $authorLength > 80) {
            $errors[] = 'Автор должен содержать от 2 до 80 символов (сейчас: ' . $authorLength . ').';
        }
    }

    if (empty($errors)) {
        try {
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO books (title, content, author) VALUES (?, ?, ?)');
                $stmt->execute([$title, $content, $author]);
            } elseif ($action === 'update') {
                $stmt = $pdo->prepare('UPDATE books SET title = ?, content = ?, author = ? WHERE id = ?');
                $stmt->execute([$title, $content, $author, $id]);
            } else {
                $stmt = $pdo->prepare('DELETE FROM books WHERE id = ?');
                $stmt->execute([$id]);
            }

            // POST → 303 → GET: обновление страницы не повторяет операцию.
            header('Location: admin.php?saved=1', true, 303);
            exit;
        } catch (PDOException $e) {
            error_log((string) $e);
            $errors[] = 'Ошибка при сохранении в базу данных.';
        }
    }
}

// === GET ?edit=id — подготовка формы редактирования ===
if (!$errors && isset($_GET['edit'])) {
    $editId = is_string($_GET['edit'])
        ? filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    if ($editId === false) {
        http_response_code(400);
        $errors[] = 'Некорректный идентификатор для редактирования.';
    } else {
        $stmt = $pdo->prepare('SELECT id, title, content, author FROM books WHERE id = ?');
        $stmt->execute([$editId]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) {
            http_response_code(404);
            $errors[] = 'Книга не найдена.';
        } else {
            $editing = true;
            $id = (int) $item['id'];
            $title = $item['title'];
            $content = $item['content'];
            $author = $item['author'];
        }
    }
}

// Список книг для таблицы.
$stmt = $pdo->query('SELECT id, title, content, created_at, author FROM books ORDER BY id DESC');
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/includes/header.php';
?>

<h1>Управление книгами</h1>

<p class="meta">Раздел доступен только администратору. Изменения сохраняются в базе данных variant_05.</p>

<?php if (isset($_GET['saved'])): ?>
    <p class="success">Операция выполнена успешно.</p>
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

<h2><?= $editing ? 'Редактирование книги' : 'Добавить книгу' ?></h2>

<form class="form" method="post" action="admin.php">
    <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">
    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
    <input type="hidden" name="id" value="<?= (int) $id ?>">

    <label>Название (3–120 символов)
        <input name="title" minlength="3" maxlength="120" required value="<?= auth_e($title) ?>">
    </label>

    <label>Описание (20–3000 символов)
        <textarea name="content" minlength="20" maxlength="3000" required><?= auth_e($content) ?></textarea>
    </label>

    <label>Автор (2–80 символов)
        <input name="author" minlength="2" maxlength="80" required value="<?= auth_e($author) ?>">
    </label>

    <div class="actions">
        <button type="submit"><?= $editing ? 'Сохранить книгу' : 'Добавить книгу' ?></button>
        <?php if ($editing): ?>
            <a href="admin.php">Отмена</a>
        <?php endif; ?>
    </div>
</form>

<h2>Список книг</h2>

<?php if (empty($books)): ?>
    <p>Книг пока нет.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Название</th>
                    <th scope="col">Автор</th>
                    <th scope="col">Дата</th>
                    <th scope="col">Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $item): ?>
                    <tr>
                        <td><?= (int) $item['id'] ?></td>
                        <td><?= auth_e($item['title']) ?></td>
                        <td><span class="tag"><?= auth_e(trim((string) $item['author'])) ?></span></td>
                        <td><?= auth_e($item['created_at']) ?></td>
                        <td>
                            <a href="admin.php?edit=<?= (int) $item['id'] ?>">Редактировать</a>
                            <form method="post" action="admin.php" style="display: inline;" onsubmit="return confirm('Удалить книгу «<?= auth_e($item['title']) ?>»?');">
                                <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
