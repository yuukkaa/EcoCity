<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\RegistrationValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    use RegistrationValidationRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => $this->passwordRules(),
        ];
    }

    public function messages(): array
    {
        return $this->registrationMessages();
    }
}
