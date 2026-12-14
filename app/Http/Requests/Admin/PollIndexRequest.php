<?php

namespace App\Http\Requests\Admin;

use App\Enums\PollStatus;
use App\Models\Poll;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Параметры фильтров списка опросов. Все параметры живут в адресной строке.
 */
class PollIndexRequest extends FormRequest
{
    public const SORTS = ['created_at', 'responses_count'];

    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Poll::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', Rule::enum(PollStatus::class)],
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /**
     * @return array{category: ?int, status: ?PollStatus, search: ?string, sort: string, direction: string}
     */
    public function filters(): array
    {
        $search = trim((string) $this->validated('search'));

        return [
            'category' => $this->validated('category') !== null ? (int) $this->validated('category') : null,
            'status' => $this->validated('status') !== null ? PollStatus::from($this->validated('status')) : null,
            'search' => $search === '' ? null : $search,
            'sort' => $this->validated('sort') ?? 'created_at',
            'direction' => $this->validated('direction') ?? 'desc',
        ];
    }
}
