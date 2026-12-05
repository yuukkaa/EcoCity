<?php

namespace App\Http\Requests\Event;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class SaveAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event && ($this->user()?->can('markAttendance', $event) ?? false);
    }

    public function rules(): array
    {
        return [
            'attended' => ['nullable', 'array'],
            'attended.*' => ['integer'],
        ];
    }
}
