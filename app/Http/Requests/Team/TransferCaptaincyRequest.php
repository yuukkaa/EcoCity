<?php

namespace App\Http\Requests\Team;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;

class TransferCaptaincyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        return $team instanceof Team && ($this->user()?->can('manage', $team) ?? false);
    }

    public function rules(): array
    {
        return [
            'new_captain_id' => ['required', 'integer', 'exists:users,id'],
            'current_password' => ['required', 'current_password'],
        ];
    }

    public function attributes(): array
    {
        return [
            'new_captain_id' => '«Новый капитан»',
            'current_password' => '«Текущий пароль»',
        ];
    }
}
