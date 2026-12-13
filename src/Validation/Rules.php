<?php

declare(strict_types=1);

namespace Only\Validation;

final class Rules
{
    private const NAME_MIN = 3;
    private const NAME_MAX = 30;
    private const PASSWORD_MIN = 8;
    private const PASSWORD_MAX = 128;
    private const EMAIL_MAX = 254;

    public static function name(string $raw): ?array
    {
        $value = trim($raw);
        $length = mb_strlen($value);

        if ($length < self::NAME_MIN || $length > self::NAME_MAX) {
            return ['key' => 'validation.name.length', 'params' => [
                'min' => self::NAME_MIN,
                'max' => self::NAME_MAX,
            ]];
        }

        if (preg_match('/^[\p{L}][\p{L}\p{Zs}\-]*$/u', $value) !== 1) {
            return ['key' => 'validation.name.chars', 'params' => []];
        }

        return null;
    }

    public static function phone(string $raw): ?array
    {
        if (Phone::normalize($raw) === null) {
            return ['key' => 'validation.phone.format', 'params' => []];
        }

        return null;
    }

    public static function email(string $raw): ?array
    {
        $value = trim($raw);

        if (mb_strlen($value) > self::EMAIL_MAX) {
            return ['key' => 'validation.email.length', 'params' => ['max' => self::EMAIL_MAX]];
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return ['key' => 'validation.email.format', 'params' => []];
        }

        return null;
    }

    public static function password(string $raw): ?array
    {
        $length = strlen($raw);

        if ($length < self::PASSWORD_MIN || $length > self::PASSWORD_MAX) {
            return ['key' => 'validation.password.length', 'params' => [
                'min' => self::PASSWORD_MIN,
                'max' => self::PASSWORD_MAX,
            ]];
        }

        $hasLetter = preg_match('/\p{L}/u', $raw) === 1;
        $hasDigit = preg_match('/\d/', $raw) === 1;

        if (!$hasLetter || !$hasDigit) {
            return ['key' => 'validation.password.complexity', 'params' => []];
        }

        return null;
    }

    public static function passwordRepeat(string $password, string $repeat): ?array
    {
        if (!hash_equals($password, $repeat)) {
            return ['key' => 'validation.password.mismatch', 'params' => []];
        }

        return null;
    }

    public static function required(string $raw): ?array
    {
        if (trim($raw) === '') {
            return ['key' => 'validation.required', 'params' => []];
        }

        return null;
    }
}
