<?php

namespace App\Http\Requests\Admin;

use App\Models\Poll;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Фильтры статистики: короткая ссылка и период (дни в часовом поясе варианта).
 */
class PollStatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewStats', $this->route('poll'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Poll $poll */
        $poll = $this->route('poll');

        return [
            'link' => ['nullable', 'integer', Rule::exists('short_links', 'id')->where('poll_id', $poll->id)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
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
     * @return array{link: ?int, from: ?string, to: ?string}
     */
    public function filters(): array
    {
        return [
            'link' => $this->validated('link') !== null ? (int) $this->validated('link') : null,
            'from' => $this->validated('from'),
            'to' => $this->validated('to'),
        ];
    }
}
