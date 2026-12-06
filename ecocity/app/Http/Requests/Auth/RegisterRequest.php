<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\ValidatesPersonData;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use ValidatesPersonData;

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareNormalizedContactFields();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => $this->fullNameRules(),
            'email' => $this->emailRules(uniqueInUsers: true),
            'phone' => $this->phoneRules(uniqueInUsers: true),
            'password' => $this->passwordRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => __('ecocity.messages.email_taken'),
            'phone.unique' => 'Пользователь с таким номером телефона уже зарегистрирован.',
        ];
    }
}
