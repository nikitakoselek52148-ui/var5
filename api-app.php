<?php
// Страница работы с API через fetch без перезагрузки страницы (ЛР 7).
require __DIR__ . '/includes/header.php';
?>

<h1>Книги без перезагрузки</h1>

<p>Список книг загружается через JavaScript (fetch API). Добавлять и удалять книги может только администратор: гость получит ошибку 401, обычный пользователь — 403.</p>

<button id="reload" type="button">Загрузить книги</button>

<p id="admin-note" class="meta">Добавлять и удалять книги может только администратор (роль admin): войдите под учётной записью администратора.</p>

<form id="book-form" class="form" hidden>
    <label>Название (3–120 символов)
        <input name="title" minlength="3" maxlength="120" required>
    </label>
    <label>Описание (20–3000 символов)
        <textarea name="content" minlength="20" maxlength="3000" required></textarea>
    </label>
    <label>Автор (2–80 символов)
        <input name="author" minlength="2" maxlength="80" required>
    </label>
    <button type="submit">Добавить книгу</button>
</form>

<p id="message" role="status" aria-live="polite"></p>
<ul id="book-list"></ul>

<script src="api-books.js" defer></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
