<?php

namespace App\Http\Requests\Team;

use App\Models\TeamJoinRequest;
use Illuminate\Foundation\Http\FormRequest;

class RejectJoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        $joinRequest = $this->route('joinRequest');

        return $joinRequest instanceof TeamJoinRequest
            && ($this->user()?->can('manage', $joinRequest->team) ?? false);
    }

    public function rules(): array
    {
        return [
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }
}
