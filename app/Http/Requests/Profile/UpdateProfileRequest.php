<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\RegistrationValidationRules;
use App\Support\PhoneHelper;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    use RegistrationValidationRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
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
        $userId = $this->user()->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => $this->emailRules($userId),
            'phone' => $this->phoneRules($userId),
        ];
    }

    public function messages(): array
    {
        return $this->registrationMessages();
    }
}
