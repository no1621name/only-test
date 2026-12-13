<?php

declare(strict_types=1);

namespace Only;

final class Request
{
    public static function post(string $key): ?string
    {
        $value = $_POST[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    public static function postString(string $key, string $default = ''): string
    {
        return self::post($key) ?? $default;
    }

    public static function query(string $key): ?string
    {
        $value = $_GET[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    public static function cookie(string $key): ?string
    {
        $value = $_COOKIE[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    public static function server(string $key): ?string
    {
        $value = $_SERVER[$key] ?? null;

        return is_string($value) ? $value : null;
    }
}
