<?php

declare(strict_types=1);

namespace Only\Tests\Unit;

use Only\Csrf;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsStableWithinSession(): void
    {
        $first = Csrf::token();

        self::assertSame($first, Csrf::token());
        self::assertSame(64, strlen($first));
    }

    public function testValidateAcceptsOnlyExactToken(): void
    {
        $token = Csrf::token();

        self::assertTrue(Csrf::validate($token));
        self::assertFalse(Csrf::validate('wrong'));
        self::assertFalse(Csrf::validate(null));
    }

    public function testRotateForcesNewToken(): void
    {
        $old = Csrf::token();
        Csrf::rotate();

        self::assertNotSame($old, Csrf::token());
    }
}
