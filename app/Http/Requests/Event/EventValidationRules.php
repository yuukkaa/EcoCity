<?php

namespace App\Http\Requests\Event;

use App\Support\DateTimeHelper;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

trait EventValidationRules
{
    /**
     * @return array<string, mixed>
     */
    protected function baseEventRules(): array
    {
        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'area_id' => ['required', 'integer', 'exists:areas,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'location' => ['required', 'string', 'max:255'],
            'max_participants' => ['required', 'integer', 'min:'.$minTeamSize, 'max:1000'],
            'registration_starts_at' => ['required', 'date'],
            'registration_ends_at' => ['required', 'date', 'after_or_equal:registration_starts_at', 'before_or_equal:starts_at'],
            'image' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ];
    }

    protected function validateDurationAndImage(Validator $validator): void
    {
        $startsRaw = $this->input('starts_at');
        $endsRaw = $this->input('ends_at');

        if ($startsRaw && $endsRaw) {
            try {
                $starts = Carbon::parse($startsRaw, DateTimeHelper::DISPLAY_TZ);
                $ends = Carbon::parse($endsRaw, DateTimeHelper::DISPLAY_TZ);
                if ($ends->gt($starts) && $starts->diffInMinutes($ends) > 720) {
                    $validator->errors()->add('ends_at', 'Длительность мероприятия не должна превышать 12 часов.');
                }
            } catch (\Throwable) {
                // Invalid date handled by date rule
            }
        }

        if ($this->hasFile('image')) {
            $file = $this->file('image');
            $realPath = $file->getRealPath();
            $info = $realPath ? @getimagesize($realPath) : false;
            $finfo = $realPath ? (new \finfo(FILEINFO_MIME_TYPE))->file($realPath) : null;

            if (! in_array($finfo, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $validator->errors()->add('image', 'Изображение должно быть в формате JPEG, PNG или WebP.');
            } elseif ($info === false || $info[0] < 800 || $info[1] < 450) {
                $validator->errors()->add('image', 'Разрешение изображения должно быть не менее 800×450 пикселей.');
            }
        }
    }
}
