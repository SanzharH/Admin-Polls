<?php

namespace App\Http\Requests\Admin;

use App\Models\AuditLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Фильтры журнала: пользователь, сущность, период (дни в часовом поясе варианта).
 */
class AuditIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', AuditLog::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'user' => ['nullable', 'integer', 'exists:users,id'],
            'entity' => ['nullable', Rule::in(array_keys(AuditLog::ENTITY_LABELS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['user' => 'пользователь', 'entity' => 'сущность', 'from' => 'дата «с»', 'to' => 'дата «по»'];
    }

    /**
     * @return array{user: ?int, entity: ?string, from: ?string, to: ?string}
     */
    public function filters(): array
    {
        return [
            'user' => $this->validated('user') !== null ? (int) $this->validated('user') : null,
            'entity' => $this->validated('entity'),
            'from' => $this->validated('from'),
            'to' => $this->validated('to'),
        ];
    }
}
