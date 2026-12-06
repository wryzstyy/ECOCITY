<?php

namespace App\Http\Requests\Volunteer;

use App\Enums\ParticipationFormat;
use App\Http\Requests\Concerns\ValidatesPersonData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVolunteerApplicationRequest extends FormRequest
{
    use ValidatesPersonData;

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareNormalizedContactFields();

        if ($this->input('participation_format') !== ParticipationFormat::Team->value) {
            $this->merge(['team_name' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if (filled($this->input('website'))) {
            return [
                'website' => ['nullable', 'string'],
            ];
        }

        return [
            'full_name' => $this->fullNameRules(),
            'email' => $this->emailRules(uniqueInUsers: false),
            'phone' => $this->phoneRules(uniqueInUsers: false),
            'participation_format' => ['required', Rule::in([ParticipationFormat::Individual->value, ParticipationFormat::Team->value])],
            'team_name' => [
                'nullable',
                'string',
                'max:100',
                Rule::requiredIf(fn (): bool => $this->input('participation_format') === ParticipationFormat::Team->value),
            ],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'preferred_times' => ['required', 'array', 'min:1'],
            'preferred_times.*' => ['required', Rule::in(['weekday_morning', 'weekday_evening', 'weekends'])],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string'],
        ];
    }
}
