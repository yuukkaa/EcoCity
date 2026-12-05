<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class DateTimeHelper
{
    public const DISPLAY_TZ = 'Asia/Almaty';

    public const DISPLAY_FORMAT = 'd.m.Y H:i';

    public static function format(?CarbonInterface $dt): string
    {
        if ($dt === null) {
            return '—';
        }

        return $dt->copy()->timezone(self::DISPLAY_TZ)->format(self::DISPLAY_FORMAT);
    }

    public static function toInput(?CarbonInterface $dt): string
    {
        if ($dt === null) {
            return '';
        }

        return $dt->copy()->timezone(self::DISPLAY_TZ)->format('Y-m-d\TH:i');
    }

    public static function parseFromAlmaty(string $value): Carbon
    {
        return Carbon::parse($value, self::DISPLAY_TZ)->utc();
    }
}
