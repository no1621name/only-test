<?php

declare(strict_types=1);

namespace Only;

final class Config
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);

        if ($value === false || $value === '') {
            return $default;
        }

        return $value;
    }

    public static function dbDsn(): string
    {
        return sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            self::get('DB_HOST', 'postgres'),
            self::get('DB_PORT', '5432'),
            self::get('DB_NAME', 'only'),
        );
    }

    public static function dbUser(): string
    {
        return (string) self::get('DB_USER', 'only');
    }

    public static function dbPassword(): string
    {
        return (string) self::get('DB_PASSWORD', 'only');
    }

    public static function defaultLocale(): string
    {
        $locale = self::get('APP_LANG_DEFAULT', 'ru');

        return in_array($locale, ['ru', 'en'], true) ? $locale : 'ru';
    }

    public static function secureCookies(): bool
    {
        return self::get('APP_SECURE_COOKIES') === '1';
    }

    public static function captchaEnabled(): bool
    {
        return self::get('CAPTCHA_ENABLED') === '1'
            && self::get('SMARTCAPTCHA_SITEKEY') !== null
            && self::get('SMARTCAPTCHA_SECRET') !== null;
    }
}
