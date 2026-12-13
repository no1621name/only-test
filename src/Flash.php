<?php

declare(strict_types=1);

namespace Only;

final class Flash
{
    public static function addError(string $message): void
    {
        self::push('only_flash_error', $message);
    }

    public static function addSuccess(string $message): void
    {
        self::push('only_flash_success', $message);
    }

    public static function pullError(): ?string
    {
        return self::pull('only_flash_error');
    }

    public static function pullSuccess(): ?string
    {
        return self::pull('only_flash_success');
    }

    private static function push(string $key, string $message): void
    {
        $_SESSION[$key] = $message;
    }

    private static function pull(string $key): ?string
    {
        $value = $_SESSION[$key] ?? null;

        if (!is_string($value)) {
            return null;
        }

        unset($_SESSION[$key]);

        return $value;
    }
}
