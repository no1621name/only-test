<?php

declare(strict_types=1);

namespace Only\I18n;

use Only\Config;
use Only\Request;

final class I18n
{
    private const COOKIE = 'lang';

    private static string $locale = 'ru';

    private static array $dictionaries = [];

    public static function init(): void
    {
        $cookie = Request::cookie(self::COOKIE);
        self::$locale = $cookie === 'ru' || $cookie === 'en'
            ? $cookie
            : Config::defaultLocale();
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    public static function translate(string $key, array $params = []): string
    {
        $text = self::lookup(self::dictionary(self::$locale), $key)
            ?? self::lookup(self::dictionary('en'), $key)
            ?? $key;

        foreach ($params as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }

        return $text;
    }

    private static function dictionary(string $locale): array
    {
        if (!isset(self::$dictionaries[$locale])) {
            self::$dictionaries[$locale] = self::loadDictionary($locale);
        }

        return self::$dictionaries[$locale];
    }

    private static function loadDictionary(string $locale): array
    {
        $path = __DIR__ . '/dict/' . $locale . '.json';

        if (!is_file($path)) {
            return [];
        }

        $raw = file_get_contents($path);
        $decoded = $raw === false ? null : json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    private static function lookup(array $dictionary, string $key): ?string
    {
        $value = $dictionary;

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }

            $value = $value[$segment];
        }

        return is_string($value) ? $value : null;
    }
}
