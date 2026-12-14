<?php

namespace App\Http\Requests\Admin;

use App\Models\Poll;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Фильтры списка ответов и экспорта CSV (одни и те же параметры адресной строки).
 * Даты «с» и «по» — календарные дни в часовом поясе варианта.
 */
class ResponseIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Poll $poll */
        $poll = $this->route('poll');

        return $this->user()->can(
            $this->routeIs('admin.polls.responses.export') ? 'exportResponses' : 'viewResponses',
            $poll,
        );
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Poll $poll */
        $poll = $this->route('poll');

        return [
            // Ссылка — только этого опроса, в том числе удалённая.
            'link' => ['nullable', 'integer', Rule::exists('short_links', 'id')->where('poll_id', $poll->id)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'suspicious' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['link' => 'ссылка', 'from' => 'дата «с»', 'to' => 'дата «по»'];
    }

    /**
     * @return array{link: ?int, from: ?string, to: ?string, suspicious: bool}
     */
    public function filters(): array
    {
        return [
            'link' => $this->validated('link') !== null ? (int) $this->validated('link') : null,
            'from' => $this->validated('from'),
            'to' => $this->validated('to'),
            'suspicious' => (bool) $this->validated('suspicious'),
        ];
    }
}
