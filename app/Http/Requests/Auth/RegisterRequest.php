<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\RegistrationValidationRules;
use App\Support\PhoneHelper;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use RegistrationValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalizedPhone = PhoneHelper::normalize($this->input('phone'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => $this->normalizeEmail($this->input('email')),
            'phone' => $normalizedPhone ?? trim((string) $this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => $this->emailRules(),
            'phone' => $this->phoneRules(),
            'password' => $this->passwordRules(),
        ];
    }

    public function messages(): array
    {
        return $this->registrationMessages();
    }
}
