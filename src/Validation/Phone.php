<?php

declare(strict_types=1);

namespace Only\Validation;

final class Phone
{
    public static function normalize(string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', $raw);

        if ($digits === null || $digits === '') {
            return null;
        }

        $length = strlen($digits);

        if ($length === 11 && $digits[0] === '8') {
            $digits = '7' . substr($digits, 1);
        } elseif ($length === 10) {
            $digits = '7' . $digits;
        }

        if (strlen($digits) !== 11 || $digits[0] !== '7') {
            return null;
        }

        return '+' . $digits;
    }

    public static function isPhoneLike(string $raw): bool
    {
        return self::normalize($raw) !== null;
    }
}
