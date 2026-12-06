<?php

namespace App\Http\Requests\Events;

use App\Support\DateTimeHelper;
use Illuminate\Validation\Validator;

trait ValidatesEventData
{
    /**
     * @return array<string, mixed>
     */
    protected function baseEventRules(): array
    {
        $minTeamSize = max(1, (int) config('ecocity.min_team_size', 2));

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => ['required', 'string'],
            'ends_at' => ['required', 'string'],
            'address' => ['required', 'string', 'max:255'],
            'max_participants' => ['required', 'integer', 'min:'.$minTeamSize, 'max:1000'],
            'registration_starts_at' => ['required', 'string'],
            'registration_ends_at' => ['required', 'string'],
            'image' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ];
    }

    protected function validateEventDates(Validator $validator): void
    {
        $starts = DateTimeHelper::parseFromDisplay($this->input('starts_at'));
        $ends = DateTimeHelper::parseFromDisplay($this->input('ends_at'));
        $regStarts = DateTimeHelper::parseFromDisplay($this->input('registration_starts_at'));
        $regEnds = DateTimeHelper::parseFromDisplay($this->input('registration_ends_at'));

        if ($starts === null) {
            $validator->errors()->add('starts_at', 'Укажите корректную дату и время начала мероприятия.');
        }

        if ($ends === null) {
            $validator->errors()->add('ends_at', 'Укажите корректную дату и время окончания мероприятия.');
        }

        if ($regStarts === null) {
            $validator->errors()->add('registration_starts_at', 'Укажите корректную дату и время начала регистрации.');
        }

        if ($regEnds === null) {
            $validator->errors()->add('registration_ends_at', 'Укажите корректную дату и время окончания регистрации.');
        }

        if ($starts !== null && $ends !== null) {
            if ($ends->lte($starts)) {
                $validator->errors()->add('ends_at', 'Дата и время окончания должны быть позже начала мероприятия.');
            } elseif ($starts->diffInMinutes($ends) > 12 * 60) {
                $validator->errors()->add('ends_at', 'Длительность мероприятия не может превышать 12 часов.');
            }
        }

        if ($regStarts !== null && $regEnds !== null && $regEnds->lt($regStarts)) {
            $validator->errors()->add('registration_ends_at', 'Окончание регистрации не может быть раньше её начала.');
        }

        if ($starts !== null && $regEnds !== null && $regEnds->gt($starts)) {
            $validator->errors()->add('registration_ends_at', 'Окончание регистрации не может быть позже начала мероприятия.');
        }
    }
}
