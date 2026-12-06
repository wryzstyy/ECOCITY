<?php

namespace App\Http\Requests\Events;

use App\Models\Event;
use App\Support\DateTimeHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateEventRequest extends FormRequest
{
    use ValidatesEventData;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $event = $this->route('event');
        if ($event instanceof Event && $event->status->locksScheduleAndCapacity()) {
            $merge = [];
            if (! $this->filled('starts_at')) {
                $merge['starts_at'] = DateTimeHelper::formatInput($event->starts_at);
            }
            if (! $this->filled('ends_at')) {
                $merge['ends_at'] = DateTimeHelper::formatInput($event->ends_at);
            }
            if (! $this->filled('max_participants')) {
                $merge['max_participants'] = $event->max_participants;
            }
            if ($merge !== []) {
                $this->merge($merge);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge($this->baseEventRules(), [
            'version' => ['required', 'integer', 'min:1'],
            'remove_image' => ['nullable', 'boolean'],
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $this->validateEventDates($v);
        });
    }
}
