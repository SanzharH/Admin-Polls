/*
 * Форма прохождения опроса: кнопка «Отправить» недоступна, пока не отвечены
 * все обязательные вопросы. Для «нескольких вариантов» после выбора максимума
 * остальные варианты блокируются. Без JS форма работает — всё проверяет сервер.
 */
(function () {
    'use strict';

    var form = document.getElementById('poll-pass-form');
    if (!form) {
        return;
    }

    var submit = form.querySelector('[data-submit]');
    var hint = form.querySelector('[data-submit-hint]');
    var questions = Array.prototype.slice.call(form.querySelectorAll('[data-question]'));

    function checkedCount(question) {
        return question.querySelectorAll('input:checked').length;
    }

    function isAnswered(question) {
        switch (question.dataset.type) {
            case 'text':
                return question.querySelector('textarea').value.trim() !== '';
            case 'multiple':
                return checkedCount(question) >= Math.max(1, parseInt(question.dataset.min, 10) || 1);
            default:
                return checkedCount(question) > 0;
        }
    }

    function limitMultiple(question) {
        if (question.dataset.type !== 'multiple') {
            return;
        }
        var max = parseInt(question.dataset.max, 10);
        var reached = checkedCount(question) >= max;
        question.querySelectorAll('input[type=checkbox]').forEach(function (box) {
            box.disabled = reached && !box.checked;
        });
    }

    function update() {
        questions.forEach(limitMultiple);
        var ready = questions.every(function (question) {
            return question.dataset.required !== '1' || isAnswered(question);
        });
        submit.disabled = !ready;
        hint.hidden = ready;
    }

    form.addEventListener('change', update);
    form.addEventListener('input', update);
    form.addEventListener('submit', function () {
        // Защита от двойного клика; повторную отправку отсекает и одноразовый токен на сервере.
        submit.disabled = true;
    });
    update();
})();
