<?php

namespace App\Http\Requests\Concerns;

use App\Support\PhoneHelper;
use Illuminate\Validation\Rule;

trait RegistrationValidationRules
{
    protected function normalizeEmail(?string $email): string
    {
        return mb_strtolower(trim((string) $email), 'UTF-8');
    }

    /**
     * @return list<mixed>
     */
    protected function emailRules(?int $ignoreUserId = null): array
    {
        $unique = Rule::unique('users', 'email');
        if ($ignoreUserId !== null) {
            $unique->ignore($ignoreUserId);
        }

        return ['required', 'string', 'email', 'max:255', $unique];
    }

    /**
     * @return list<mixed>
     */
    protected function phoneRules(?int $ignoreUserId = null): array
    {
        $unique = Rule::unique('users', 'phone');
        if ($ignoreUserId !== null) {
            $unique->ignore($ignoreUserId);
        }

        return [
            'required',
            'string',
            'max:30',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (PhoneHelper::normalize((string) $value) === null) {
                    $fail('Укажите корректный номер телефона в формате +7 (701) 123-45-67.');
                }
            },
            $unique,
        ];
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
            'regex:/[A-Za-zА-Яа-яЁё]/u',
            'regex:/\d/',
            'confirmed',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function registrationMessages(): array
    {
        return [
            'email.unique' => __('ecocity.email_taken'),
            'phone.unique' => __('ecocity.phone_taken'),
            'password.min' => 'Пароль должен содержать не менее 8 символов.',
            'password.regex' => 'Пароль должен содержать минимум одну букву и одну цифру.',
        ];
    }
}
