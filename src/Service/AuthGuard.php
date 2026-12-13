<?php

declare(strict_types=1);

namespace Only\Service;

use Only\Model\User;

final class AuthGuard
{
    private static ?User $user = null;
    private static bool $resolved = false;

    public static function user(): ?User
    {
        if (!self::$resolved) {
            self::$user = (new TokenService())->resolveUser();
            self::$resolved = true;
        }

        return self::$user;
    }

    public static function requireUser(): User
    {
        $user = self::user();

        if ($user === null) {
            redirect('/');
        }

        return $user;
    }
}
