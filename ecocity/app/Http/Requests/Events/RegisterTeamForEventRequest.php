<?php

namespace App\Http\Requests\Events;

use Illuminate\Foundation\Http\FormRequest;

class RegisterTeamForEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'waitlist' => ['nullable', 'boolean'],
        ];
    }
}
