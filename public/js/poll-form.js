/**
 * Динамическая форма опроса: добавление/удаление вопросов и вариантов без перезагрузки,
 * смена типа вопроса, изменение порядка. Все правила дублируются на сервере (PollRequest).
 */
(function () {
    const form = document.getElementById('poll-form');
    if (!form) {
        return;
    }

    const list = form.querySelector('[data-questions]');
    const questionTemplate = document.getElementById('question-template').innerHTML;
    const optionTemplate = document.getElementById('option-template').innerHTML;
    let nextQuestionKey = parseInt(list.dataset.nextKey, 10) || 0;

    function fromHtml(html) {
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        return wrapper.firstElementChild;
    }

    // Скрытые разделы не отправляются: их поля отключаются.
    function toggleSection(section, visible) {
        section.hidden = !visible;
        section.querySelectorAll('input, select, textarea').forEach(function (input) {
            // Поля без name — только для отображения (заблокированный режим), они всегда отключены.
            input.disabled = !input.name || !visible;
        });
    }

    function applyType(question) {
        const type = question.querySelector('[data-type]').value;
        question.querySelectorAll('[data-section]').forEach(function (section) {
            const name = section.dataset.section;
            const visible = name === 'options' ? (type === 'single' || type === 'multiple') : name === type;
            toggleSection(section, visible);
        });

        const options = question.querySelector('[data-options]');
        if ((type === 'single' || type === 'multiple') && options.children.length === 0) {
            addOption(question);
            addOption(question);
        }
    }

    function renumber() {
        list.querySelectorAll('[data-question]').forEach(function (question, index) {
            question.querySelector('[data-number]').textContent = index + 1;
        });
    }

    function addQuestion() {
        const key = String(nextQuestionKey++);
        const question = fromHtml(questionTemplate.split('__Q__').join(key));
        list.appendChild(question);
        applyType(question);
        renumber();
        question.querySelector('input[type=text]').focus();
    }

    function addOption(question) {
        const options = question.querySelector('[data-options]');
        if (options.children.length >= 6) {
            alert('Не больше 6 вариантов ответа.');
            return;
        }
        const optionKey = String(parseInt(question.dataset.nextOption, 10) || 0);
        question.dataset.nextOption = String(parseInt(optionKey, 10) + 1);
        const html = optionTemplate.split('__Q__').join(question.dataset.key).split('__O__').join(optionKey);
        options.appendChild(fromHtml(html));
    }

    form.addEventListener('click', function (event) {
        const button = event.target.closest('[data-action]');
        if (!button) {
            return;
        }
        const action = button.dataset.action;
        const question = button.closest('[data-question]');

        if (action === 'add-question') {
            addQuestion();
        } else if (action === 'remove-question') {
            if (list.querySelectorAll('[data-question]').length <= 1) {
                alert('В опросе должен быть хотя бы один вопрос.');
                return;
            }
            question.remove();
            renumber();
        } else if (action === 'add-option') {
            addOption(question);
        } else if (action === 'remove-option') {
            button.closest('[data-option]').remove();
        } else if (action === 'move-up' && question.previousElementSibling) {
            list.insertBefore(question, question.previousElementSibling);
            renumber();
        } else if (action === 'move-down' && question.nextElementSibling) {
            list.insertBefore(question.nextElementSibling, question);
            renumber();
        }
    });

    form.addEventListener('change', function (event) {
        if (event.target.matches('select[data-type]')) {
            applyType(event.target.closest('[data-question]'));
        }
    });

    list.querySelectorAll('[data-question]').forEach(applyType);
    if (list.querySelectorAll('[data-question]').length === 0) {
        addQuestion();
    }
    renumber();
})();
