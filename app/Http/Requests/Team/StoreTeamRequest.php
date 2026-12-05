<?php

namespace App\Http\Requests\Team;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;

class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Team::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) preg_replace('/\s+/u', ' ', (string) $this->input('name'))),
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:3',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = Team::normalizeName((string) $value);
                    $exists = Team::where('is_disbanded', false)
                        ->whereRaw('LOWER(REGEXP_REPLACE(TRIM(name), "[[:space:]]+", " ")) = ?', [$normalized])
                        ->exists();

                    if ($exists) {
                        $fail('Команда с таким названием уже существует.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => '«Название команды»',
            'description' => '«Описание»',
        ];
    }
}
