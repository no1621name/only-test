<?php

declare(strict_types=1);

namespace Only\Tests\Integration;

use Only\Database;
use PHPUnit\Framework\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    protected function setUp(): void
    {
        Database::setConnection(null);
    }

    protected function tearDown(): void
    {
        $db = Database::connection();

        $db->prepare("DELETE FROM users WHERE email LIKE '%@integration.test'")->execute();
        $db->prepare("DELETE FROM rate_limit_buckets WHERE bucket LIKE '%:integration-%'")->execute();

        Database::setConnection(null);
    }
}
