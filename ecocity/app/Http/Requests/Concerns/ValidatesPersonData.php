<?php

namespace App\Http\Requests\Concerns;

use App\Support\PhoneNormalizer;
use Closure;
use Illuminate\Validation\Rule;

trait ValidatesPersonData
{
    /**
     * @return list<mixed>
     */
    protected function fullNameRules(): array
    {
        return [
            'required',
            'string',
            'min:2',
            'max:100',
            function (string $attribute, mixed $value, Closure $fail): void {
                $normalized = trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');
                if (! preg_match('/^[\p{L}\-\s]+$/u', $normalized)) {
                    $fail('Имя и фамилия могут содержать только буквы, пробел и дефис.');

                    return;
                }

                $words = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
                if (! is_array($words) || count($words) < 2) {
                    $fail('Укажите имя и фамилию (минимум два слова).');
                }
            },
        ];
    }

    /**
     * @return list<mixed>
     */
    protected function emailRules(bool $uniqueInUsers = false, ?int $ignoreUserId = null): array
    {
        $rules = [
            'required',
            'string',
            'email',
            'max:255',
        ];

        if ($uniqueInUsers) {
            $unique = Rule::unique('users', 'email');
            if ($ignoreUserId !== null) {
                $unique->ignore($ignoreUserId);
            }
            $rules[] = $unique;
        }

        return $rules;
    }

    /**
     * @return list<mixed>
     */
    protected function phoneRules(bool $uniqueInUsers = false, ?int $ignoreUserId = null): array
    {
        $rules = [
            'required',
            'string',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (PhoneNormalizer::normalize((string) $value) === null) {
                    $fail('Укажите корректный номер телефона в формате +7 (701) 123-45-67 или 87011234567.');
                }
            },
        ];

        if ($uniqueInUsers) {
            $unique = Rule::unique('users', 'phone');
            if ($ignoreUserId !== null) {
                $unique->ignore($ignoreUserId);
            }
            $rules[] = $unique;
        }

        return $rules;
    }

    /**
     * @return list<mixed>
     */
    protected function passwordRules(): array
    {
        return [
            'required',
            'string',
            'min:8',
            'confirmed',
            function (string $attribute, mixed $value, Closure $fail): void {
                $pwd = (string) $value;
                if (! preg_match('/\p{L}/u', $pwd) || ! preg_match('/\d/', $pwd)) {
                    $fail('Пароль должен содержать не менее 8 символов, минимум одну букву и одну цифру.');
                }
            },
        ];
    }

    protected function prepareNormalizedContactFields(string $emailField = 'email', string $phoneField = 'phone'): void
    {
        $merge = [];

        if ($this->has($emailField) && is_string($this->input($emailField))) {
            $merge[$emailField] = mb_strtolower(trim($this->input($emailField)), 'UTF-8');
        }

        if ($this->has($phoneField) && is_string($this->input($phoneField))) {
            $normalized = PhoneNormalizer::normalize($this->input($phoneField));
            if ($normalized !== null) {
                $merge[$phoneField] = $normalized;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }
}
