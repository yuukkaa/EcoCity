<?php

namespace App\Http\Requests\Volunteer;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Concerns\RegistrationValidationRules;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Support\PhoneHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVolunteerApplicationRequest extends FormRequest
{
    use RegistrationValidationRules;

    public const TIME_OPTIONS = [
        'Будние дни утром',
        'Будние дни вечером',
        'Выходные дни',
    ];

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $normalizedPhone = PhoneHelper::normalize($this->input('phone'));
        $format = $this->input('participation_format');

        $this->merge([
            'full_name' => trim((string) $this->input('full_name')),
            'email' => $this->normalizeEmail($this->input('email')),
            'phone' => $normalizedPhone ?? trim((string) $this->input('phone')),
            'team_name' => $format === ParticipationFormat::Team->value
                ? trim((string) $this->input('team_name'))
                : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\-]+(?:\s+[\p{L}\-]+)+$/u'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $email = (string) $value;
                    if (User::where('email', $email)->exists()) {
                        $fail(__('ecocity.volunteer_user_exists'));

                        return;
                    }
                    if (VolunteerApplication::where('email', $email)
                        ->where('status', VolunteerApplicationStatus::Pending->value)
                        ->exists()) {
                        $fail(__('ecocity.volunteer_pending_exists'));
                    }
                },
            ],
            'phone' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (PhoneHelper::normalize((string) $value) === null) {
                        $fail('Укажите корректный номер телефона в формате +7 (701) 123-45-67.');
                    }
                },
            ],
            'participation_format' => ['required', Rule::in([
                ParticipationFormat::Individual->value,
                ParticipationFormat::Team->value,
            ])],
            'team_name' => ['nullable', 'required_if:participation_format,team', 'string', 'max:50'],
            'preferred_area_id' => ['required', 'integer', 'exists:areas,id'],
            'preferred_times' => ['required', 'array', 'min:1'],
            'preferred_times.*' => ['string', Rule::in(self::TIME_OPTIONS)],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.regex' => 'Укажите имя и фамилию (только буквы, пробел и дефис, минимум два слова).',
            'team_name.required_if' => 'Укажите название команды при участии в составе команды.',
            'preferred_times.required' => 'Выберите хотя бы один удобный вариант времени.',
            'consent.accepted' => 'Необходимо дать согласие на обработку персональных данных.',
        ];
    }
}
