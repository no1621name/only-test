<?php

declare(strict_types=1);

namespace Only\Controller;

use Only\Config;
use Only\Request;

final class CookieSwitch
{
    public static function run(string $cookie, array $allowed, int $ttl): void
    {
        $to = Request::query('to');
        $back = Request::query('back');
        $safeBack = $back !== null && is_safe_back_path($back);

        if ($safeBack && $to !== null && in_array($to, $allowed, true)) {
            setcookie($cookie, $to, [
                'path' => '/',
                'secure' => Config::secureCookies(),
                'httponly' => true,
                'samesite' => 'Lax',
                'expires' => time() + $ttl,
            ]);
        }

        redirect($safeBack ? (string) $back : '/');
    }
}
