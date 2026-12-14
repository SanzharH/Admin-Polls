<?php

namespace App\Http\Requests\Admin;

use App\Models\ShortLink;
use App\Support\DisplayTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class ShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [ShortLink::class, $this->route('poll')]);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:64'],
            'max_responses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'expires_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ];
    }

    /**
     * Срок действия вводится в часовом поясе варианта, поэтому «в будущем»
     * проверяется после перевода в UTC, а не встроенным правилом after:now.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('expires_at')) {
                    return;
                }

                $expiresAt = DisplayTime::fromInput($this->input('expires_at'));
                if ($expiresAt !== null && ! $expiresAt->isFuture()) {
                    $validator->errors()->add('expires_at', 'Срок действия должен быть в будущем.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'название',
            'max_responses' => 'лимит прохождений',
            'expires_at' => 'срок действия',
        ];
    }

    /**
     * @return array{title: string, max_responses: ?int, expires_at: ?Carbon}
     */
    public function linkData(): array
    {
        $maxResponses = $this->validated('max_responses');

        return [
            'title' => $this->validated('title'),
            'max_responses' => $maxResponses === null ? null : (int) $maxResponses,
            'expires_at' => DisplayTime::fromInput($this->validated('expires_at')),
        ];
    }
}
