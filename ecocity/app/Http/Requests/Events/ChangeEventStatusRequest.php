<?php

namespace App\Http\Requests\Events;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeEventStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $statuses = array_map(fn (EventStatus $s) => $s->value, EventStatus::cases());

        return [
            'status' => ['required', 'string', Rule::in($statuses)],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
