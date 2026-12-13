<?php

declare(strict_types=1);

namespace Only;

use PDO;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            self::$connection = new PDO(
                Config::dbDsn(),
                Config::dbUser(),
                Config::dbPassword(),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ],
            );
        }

        return self::$connection;
    }

    public static function setConnection(?PDO $connection): void
    {
        self::$connection = $connection;
    }
}
