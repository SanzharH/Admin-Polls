<?php

namespace App\Http\Requests\Admin;

use App\Enums\PollStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangePollStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('poll'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(PollStatus::class)],
        ];
    }

    public function targetStatus(): PollStatus
    {
        return PollStatus::from($this->validated('status'));
    }
}
