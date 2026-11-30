<?php

namespace App\Helpers;

class TextHelper
{
    /** Arabic-Indic (٠-٩) and Persian (۰-۹) digits as Latin 0-9, so numbers compare equal. */
    public static function latinDigits(string $text): string
    {
        return strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    /** An identifier (invoice or tax number) in one canonical form: Latin digits, no spaces, upper case. */
    public static function identifier(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = mb_strtoupper(preg_replace('/\s+/u', '', self::latinDigits($value)) ?? '');

        return $clean === '' ? null : $clean;
    }
}
