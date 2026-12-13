<?php

declare(strict_types=1);

namespace Only\Captcha;

use Only\Config;

final class SmartCaptcha
{
    private const VERIFY_URL = 'https://smartcaptcha.yandexcloud.net/validate';

    public static function enabled(): bool
    {
        return Config::captchaEnabled();
    }

    public static function siteKey(): string
    {
        return (string) Config::get('SMARTCAPTCHA_SITEKEY', '');
    }

    public static function verify(?string $token, string $ip): bool
    {
        if (!self::enabled()) {
            return true;
        }

        if (!is_string($token) || $token === '') {
            return false;
        }

        $payload = http_build_query([
            'secret' => (string) Config::get('SMARTCAPTCHA_SECRET', ''),
            'token' => $token,
            'ip' => $ip,
        ]);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 5,
            ],
        ]);

        $response = @file_get_contents(self::VERIFY_URL, false, $context);

        if ($response === false) {
            return false;
        }

        $result = json_decode($response, true);

        return is_array($result) && ($result['status'] ?? null) === 'ok';
    }
}
