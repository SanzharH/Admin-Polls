{{-- Вариант ответа. Также используется как <template> для JS (qKey = __Q__, oKey = __O__). --}}
@php($optionError = $errors->first("questions.{$qKey}.options.{$oKey}.text"))
<div class="option-row" data-option>
    @if (! empty($o['id']))
        <input type="hidden" name="questions[{{ $qKey }}][options][{{ $oKey }}][id]" value="{{ $o['id'] }}">
    @endif
    <input type="text" name="questions[{{ $qKey }}][options][{{ $oKey }}][text]" value="{{ $o['text'] ?? '' }}"
           maxlength="128" placeholder="Вариант ответа" @class(['is-invalid' => $optionError])>
    @unless ($locked)
        <button type="button" class="btn btn-secondary btn-sm" data-action="remove-option" title="Удалить вариант">✕</button>
    @endunless
    @if ($optionError)
        <div class="field-error">{{ $optionError }}</div>
    @endif
</div>
