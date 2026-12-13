<?php

declare(strict_types=1);

namespace Only\Tests\Unit\Validation;

use Only\Validation\Phone;
use PHPUnit\Framework\TestCase;

final class PhoneTest extends TestCase
{
    public function testNormalizeAcceptsCommonRussianFormats(): void
    {
        self::assertSame('+79991234567', Phone::normalize('+7 (999) 123-45-67'));
        self::assertSame('+79991234567', Phone::normalize('89991234567'));
        self::assertSame('+79991234567', Phone::normalize('9991234567'));
        self::assertSame('+79991234567', Phone::normalize('79991234567'));
        self::assertSame('+79991234567', Phone::normalize('+79991234567'));
    }

    public function testNormalizeRejectsInvalidInput(): void
    {
        self::assertNull(Phone::normalize(''));
        self::assertNull(Phone::normalize('abc'));
        self::assertNull(Phone::normalize('999123456'));
        self::assertNull(Phone::normalize('19991234567'));
        self::assertNull(Phone::normalize('+799912345678'));
    }

    public function testIsPhoneLike(): void
    {
        self::assertTrue(Phone::isPhoneLike('+7 (999) 123-45-67'));
        self::assertTrue(Phone::isPhoneLike('89991234567'));
        self::assertFalse(Phone::isPhoneLike('user@example.com'));
        self::assertFalse(Phone::isPhoneLike('12345678901234567890'));
    }
}
