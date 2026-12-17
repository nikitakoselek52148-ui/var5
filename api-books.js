// api-books.js — загрузка, добавление и удаление книг через fetch.
// Изменяющие операции доступны администратору: сервер проверяет роль и CSRF-токен.

(function () {
    'use strict';

    const form = document.getElementById('book-form');
    const list = document.getElementById('book-list');
    const message = document.getElementById('message');
    const reload = document.getElementById('reload');
    const adminNote = document.getElementById('admin-note');

    if (!form || !list || !message || !reload) {
        return;
    }

    let books = [];
    let busy = false;
    let csrfToken = '';

    function setBusy(value) {
        busy = value;
        document.querySelectorAll('#book-form button, #reload').forEach(function (button) {
            button.disabled = value;
        });
        form.querySelectorAll('input, textarea').forEach(function (field) {
            field.disabled = value;
        });
        list.querySelectorAll('button').forEach(function (button) {
            button.disabled = value;
        });
        list.setAttribute('aria-busy', String(value));
    }

    async function request(payload) {
        const options = payload === undefined ? {} : {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(payload)
        };

        let response;
        try {
            response = await fetch('api-books.php', options);
        } catch (error) {
            throw new Error('Нет связи с сервером. Проверьте подключение и повторите действие.');
        }

        let data;
        try {
            data = await response.json();
        } catch (error) {
            throw new Error('Сервер вернул не JSON. Проверьте ответ во вкладке Network.');
        }

        if (!response.ok) {
            throw new Error(data.error || 'Ошибка HTTP ' + response.status);
        }
        return data;
    }

    async function run(task) {
        if (busy) {
            return;
        }
        setBusy(true);
        message.textContent = 'Выполняется запрос…';
        try {
            await task();
        } catch (error) {
            message.textContent = error.message;
        } finally {
            setBusy(false);
        }
    }

    function render() {
        list.replaceChildren();

        if (books.length === 0) {
            const empty = document.createElement('li');
            empty.textContent = 'Книг пока нет.';
            list.append(empty);
            return;
        }

        for (const item of books) {
            const li = document.createElement('li');

            const title = document.createElement('strong');
            title.textContent = item.title;

            const meta = document.createElement('p');
            meta.className = 'meta';
            meta.textContent = (item.created_at || '') + ' · Автор: ' + String(item.author || '').trim();

            const content = document.createElement('p');
            content.textContent = item.content;

            li.append(title, meta, content);

            // Кнопка удаления видна только администратору (когда сервер выдал CSRF-токен).
            if (csrfToken !== '') {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = 'Удалить';
                button.addEventListener('click', function () {
                    if (busy || !window.confirm('Удалить книгу «' + item.title + '»?')) {
                        return;
                    }
                    run(async function () {
                        const data = await request({ action: 'delete', id: item.id });
                        books = books.filter(function (row) {
                            return String(row.id) !== String(data.deleted);
                        });
                        render();
                        message.textContent = 'Книга удалена.';
                    });
                });
                li.append(button);
            }

            list.append(li);
        }
    }

    function loadBooks() {
        return run(async function () {
            message.textContent = 'Загрузка списка книг…';
            try {
                const data = await request();
                csrfToken = typeof data.csrf === 'string' ? data.csrf : '';
                // Форма изменения видна только администратору; сервер всё равно проверяет роль.
                const isAdmin = csrfToken !== '';
                form.hidden = !isAdmin;
                if (adminNote) {
                    adminNote.hidden = isAdmin;
                }
                books = Array.isArray(data.books) ? data.books : [];
                render();
                message.textContent = books.length === 0
                    ? 'Список загружен. Книг пока нет.'
                    : 'Список загружен. Книг: ' + books.length + '.';
            } catch (error) {
                books = [];
                list.replaceChildren();
                message.textContent = 'Ошибка загрузки: ' + error.message;
            }
        });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (busy) {
            return;
        }

        const fields = new FormData(form);
        const payload = {
            action: 'create',
            title: fields.get('title'),
            content: fields.get('content'),
            author: fields.get('author')
        };

        run(async function () {
            const data = await request(payload);
            if (data.item) {
                books.unshift(data.item);
            }
            render();
            form.reset();
            message.textContent = 'Книга добавлена.';
        });
    });

    reload.addEventListener('click', function () {
        loadBooks();
    });

    loadBooks();
})();
