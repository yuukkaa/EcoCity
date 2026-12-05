<?php

namespace App\Http\Requests\Event;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreEventRequest extends FormRequest
{
    use EventValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Event::class) ?? false;
    }

    public function rules(): array
    {
        return $this->baseEventRules();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v): void {
            $this->validateDurationAndImage($v);
        });
    }
}
