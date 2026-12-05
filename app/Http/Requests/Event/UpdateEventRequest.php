<?php

namespace App\Http\Requests\Event;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Support\DateTimeHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateEventRequest extends FormRequest
{
    use EventValidationRules;

    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event && ($this->user()?->can('update', $event) ?? false);
    }

    protected function prepareForValidation(): void
    {
        /** @var Event $event */
        $event = $this->route('event');

        if ($event instanceof Event && in_array($event->status, [
            EventStatus::RegistrationClosed,
            EventStatus::Completed,
            EventStatus::Cancelled,
        ], true)) {
            $this->merge([
                'starts_at' => $this->input('starts_at', DateTimeHelper::toInput($event->starts_at)),
                'ends_at' => $this->input('ends_at', DateTimeHelper::toInput($event->ends_at)),
                'max_participants' => $this->input('max_participants', $event->max_participants),
            ]);
        }
    }

    public function rules(): array
    {
        $rules = $this->baseEventRules();
        $rules['version'] = ['required', 'integer', 'min:1'];
        $rules['remove_image'] = ['nullable', 'boolean'];

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v): void {
            $this->validateDurationAndImage($v);
        });
    }
}
