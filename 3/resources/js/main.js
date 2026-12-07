
import * as bootstrap from 'bootstrap';

// Функция Toast
function showToast() {
    const toastEl = document.getElementById('liveToast');

    if (!toastEl) return;

    const toast = bootstrap.Toast.getOrCreateInstance(toastEl);
    toast.show();
}

window.showToast = showToast;


document.addEventListener('DOMContentLoaded', () => {

    // Получаем все карточки
    const cards = [
        ...document.querySelectorAll('#cards-container .card-view[data-url]')
    ];

    // Получаем единственный Modal
    const modal = document.getElementById('fractionModal');

    if (!modal || cards.length === 0) return;

    // Текущий индекс выбранной карточки
    let currentCardIndex = -1;

    let requestId = 0;

    // Отрисовка одного комментария
    function createCommentNode(comment) {
        const item = document.createElement('div');
        item.className = 'border-top py-2 comment-item';

        const header = document.createElement('div');
        header.className = 'd-flex justify-content-between align-items-baseline gap-2';

        const author = document.createElement('strong');
        author.className = 'comment-author';
        author.textContent = comment.user;

        // Автор, на которого подписан текущий пользователь.
        if (comment.is_following) {
            author.classList.add('comment-author--following');
        }

        const date = document.createElement('small');
        date.className = 'text-muted';
        date.textContent = comment.created_at ?? '';

        const text = document.createElement('p');
        text.className = 'mb-0 comment-text';
        text.textContent = comment.content;

        const body = document.createElement('div');
        body.className = 'd-flex justify-content-between align-items-start gap-2';
        body.append(text);

        // Кнопка удаления: свой комментарий или любой для администратора.
        if (comment.can_delete) {
            const deleteButton = document.createElement('button');
            deleteButton.type = 'button';
            deleteButton.className = 'btn btn-link btn-sm text-danger p-0 comment-delete';
            deleteButton.dataset.id = comment.id;
            deleteButton.textContent = 'Удалить';
            body.append(deleteButton);
        }

        header.append(author, date);
        item.append(header, body);

        return item;
    }

    // Секция комментариев в модальном окне.
    function renderComments(fraction) {
        const list = document.getElementById('modalComments');
        const noComments = document.getElementById('noComments');
        const form = document.getElementById('commentForm');
        //const guest = document.getElementById('commentGuest');
        const error = document.getElementById('commentError');

        if (!list) return;

        // Убираем только ранее отрисованные комментарии, заглушку оставляем.
        list.querySelectorAll('.comment-item').forEach((node) => node.remove());

        const comments = Array.isArray(fraction.comments) ? fraction.comments : [];

        comments.forEach((comment) => list.append(createCommentNode(comment)));

        if (noComments) {
            noComments.classList.toggle('d-none', comments.length > 0);
        }

        if (error) {
            error.classList.add('d-none');
            error.textContent = '';
        }

        if (form) {
            form.classList.toggle('d-none', !fraction.can_comment);
            form.action = form.dataset.urlTemplate.replace('__ID__', fraction.id);
        }

        /*if (guest) {
            guest.classList.toggle('d-none', !!fraction.can_comment);
        }*/
    }

    //загрузить карточку по index
    async function loadFraction(index) {

        const card = cards[index];

        if (!card) return;

        currentCardIndex = index;

        const currentRequest = ++requestId;

        try {
            const response = await fetch(card.dataset.url);

            if (!response.ok) {
                throw new Error(`HTTP error: ${response.status}`);
            }

            const fraction = await response.json();

            if (currentRequest !== requestId) return;


            // Заголовок
            document.getElementById('modalLabel').textContent =
                fraction.name;

            // кнопка редактирование 
            const editButton = document.getElementById('editFractionBtn');
            editButton.href = `/fractions/${fraction.id}/edit`;
            // Настраиваем форму удаления
            const deleteForm = document.getElementById('deleteFractionForm');
            const deleteUrlTemplate = deleteForm.dataset.urlTemplate;

            deleteForm.action = deleteUrlTemplate.replace('__ID__', fraction.id);

            // Показываем действия только если текущий пользователь имеет права.
            editButton.classList.toggle('d-none', !fraction.can_update);
            deleteForm.classList.toggle('d-none', !fraction.can_delete);


            // Изображение
            const image = document.getElementById('modalImg');

            image.src = fraction.image;
            image.alt = fraction.name;


            // Popover
            const popover = document.getElementById('modalPopover');

            // Удаляем предыдущий экземпляр Popover
            bootstrap.Popover.getInstance(popover)?.dispose();

            // Обновляем данные
            popover.textContent = fraction.name;

            popover.setAttribute(
                'data-bs-content',
                fraction.subtitle ?? ''
            );

            // Создаём новый Popover с обновлёнными данными
            new bootstrap.Popover(popover);


            // Описание
            document.getElementById('modalDescr').textContent =
                fraction.description;


            // Комментарии
            renderComments(fraction);


        } catch (error) {

            if (currentRequest !== requestId) return;

            console.error('Ошибка загрузки фракции:', error);

            document.getElementById('modalLabel').textContent =
                'Не удалось загрузить информацию';
        }
    }


    // открывание Модала
    modal.addEventListener('show.bs.modal', (event) => {

        const card = event.relatedTarget;

        if (!card) return;

        const index = cards.indexOf(card);

        if (index !== -1) {
            loadFraction(index);
        }
    });


    // Пролистывание стрелками - загрузка следующей или пред карточки
    document.addEventListener('keydown', (event) => {

        // Modal должен быть открыт
        if (!modal.classList.contains('show')) return;

        // Не перехватываем стрелки при работе с полями ввода
        if (event.target.closest('input, textarea, select, [contenteditable="true"]')) {
            return;
        }

        if (event.key === 'ArrowRight') {

            event.preventDefault();

            // Следующая карточка, с переходом к первой после последней
            const nextIndex = (currentCardIndex + 1) % cards.length;

            loadFraction(nextIndex);
        }

        else if (event.key === 'ArrowLeft') {

            event.preventDefault();

            // Предыдущая карточка, с переходом к последней перед первой
            const prevIndex =
                (currentCardIndex - 1 + cards.length) % cards.length;

            loadFraction(prevIndex);
        }
    });

    // форма подтверждения удаления при нажатии кнопки
    const deleteForm = document.getElementById('deleteFractionForm');

    if (deleteForm) {
        deleteForm.addEventListener('submit', function (event) {
            const confirmed = confirm('Вы действительно хотите удалить эту фракцию?');

            if (!confirmed) {
                event.preventDefault();
            }
        });
    }

    // Отправка комментария без перезагрузки страницы.
    const commentForm = document.getElementById('commentForm');

    if (commentForm) {
        commentForm.addEventListener('submit', async function (event) {
            event.preventDefault();

            const list = document.getElementById('modalComments');
            const error = document.getElementById('commentError');
            const submitButton = commentForm.querySelector('button[type="submit"]');

            if (error) {
                error.classList.add('d-none');
                error.textContent = '';
            }

            submitButton.disabled = true;

            try {
                const response = await fetch(commentForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(commentForm),
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(
                        data?.errors?.content?.[0] ??
                        data?.message ??
                        'Не удалось отправить комментарий.'
                    );
                }

                // скрытие "Комментариев пока нет"
                if (list) {
                    document.getElementById('noComments')?.classList.add('d-none');
                    list.prepend(createCommentNode(data.comment));
                }

                commentForm.reset();
            } catch (err) {
                if (error) {
                    error.textContent = err.message;
                    error.classList.remove('d-none');
                }
            } finally {
                submitButton.disabled = false;
            }
        });
    }

    // Удаление комментария (свой — автору, любой — администратору).
    const commentsContainer = document.getElementById('modalComments');

    if (commentsContainer) {
        commentsContainer.addEventListener('click', async function (event) {
            const button = event.target.closest('.comment-delete');

            if (!button) return;

            if (!confirm('Удалить этот комментарий?')) return;

            const error = document.getElementById('commentError');
            const noComments = document.getElementById('noComments');
            const token = document.querySelector('#commentForm input[name="_token"]')?.value;
            const url = commentsContainer.dataset.deleteUrlTemplate
                .replace('__ID__', button.dataset.id);

            button.disabled = true;

            try {
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token,
                    },
                });

                if (!response.ok) {
                    const data = await response.json().catch(() => ({}));

                    throw new Error(data?.message ?? 'Не удалось удалить комментарий.');
                }

                button.closest('.comment-item')?.remove();

                // Если комментариев не осталось — показываем заглушку.
                if (!commentsContainer.querySelector('.comment-item')) {
                    noComments?.classList.remove('d-none');
                }
            } catch (err) {
                if (error) {
                    error.textContent = err.message;
                    error.classList.remove('d-none');
                }
            } finally {
                button.disabled = false;
            }
        });
    }

});
