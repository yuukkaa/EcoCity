<?php

namespace App\Support;

class PhoneHelper
{
    /**
     * Нормализует телефонный номер к формату +7XXXXXXXXXX или возвращает null, если формат некорректен.
     */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === null || strlen($digits) !== 11) {
            return null;
        }

        if ($digits[0] === '8' || $digits[0] === '7') {
            return '+7'.substr($digits, 1);
        }

        return null;
    }

    /**
     * Форматирует нормализованный номер +77011234567 в +7 (701) 123-45-67.
     */
    public static function format(?string $phone): string
    {
        $normalized = self::normalize($phone);

        if ($normalized === null) {
            return (string) $phone;
        }

        $digits = substr($normalized, 2); // 10 digits

        return sprintf(
            '+7 (%s) %s-%s-%s',
            substr($digits, 0, 3),
            substr($digits, 3, 3),
            substr($digits, 6, 2),
            substr($digits, 8, 2)
        );
    }
}
