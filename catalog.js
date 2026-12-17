// catalog.js — счётчик видимых карточек и кнопка показа/скрытия описаний.

(function () {
    'use strict';

    const grid = document.getElementById('books-grid');
    const countElement = document.getElementById('card-count');
    const toggleButton = document.getElementById('toggle-descriptions');

    if (!grid || !countElement || !toggleButton) {
        return;
    }

    const cards = grid.querySelectorAll('.card');
    let descriptionsVisible = true;

    // Подсчёт видимых карточек и вывод через textContent.
    function updateCount() {
        let visible = 0;
        for (const card of cards) {
            if (window.getComputedStyle(card).display !== 'none') {
                visible++;
            }
        }
        countElement.textContent = String(visible);
    }

    // Показать или скрыть описание одной карточки.
    function setDescription(card, visible) {
        const content = card.querySelector('.card-content');
        if (!content) {
            return;
        }
        content.style.display = visible ? '' : 'none';

        const button = card.querySelector('.toggle-single');
        if (button) {
            button.textContent = visible ? 'Скрыть описание' : 'Показать описание';
        }
    }

    // Кнопка у каждой карточки: скрывает описание только выбранной карточки.
    for (const card of cards) {
        const singleButton = document.createElement('button');
        singleButton.type = 'button';
        singleButton.className = 'toggle-single';
        singleButton.textContent = 'Скрыть описание';
        singleButton.addEventListener('click', function () {
            const content = card.querySelector('.card-content');
            const isHidden = !content || content.style.display === 'none';
            setDescription(card, isHidden);
        });

        const link = card.querySelector('a.button');
        if (link && link.parentNode) {
            link.parentNode.insertBefore(singleButton, link);
            link.parentNode.insertBefore(document.createTextNode(' '), link);
        }
    }

    // Общая кнопка: скрыть или показать описания всех карточек.
    toggleButton.addEventListener('click', function () {
        descriptionsVisible = !descriptionsVisible;
        for (const card of cards) {
            setDescription(card, descriptionsVisible);
        }
        toggleButton.textContent = descriptionsVisible ? 'Скрыть описания' : 'Показать описания';
        toggleButton.setAttribute('aria-pressed', String(descriptionsVisible));
        updateCount();
    });

    updateCount();
})();
