<?php

declare(strict_types=1);

namespace Only\Tests\Unit\Validation;

use Only\Validation\Rules;
use PHPUnit\Framework\TestCase;

final class RulesTest extends TestCase
{
    public function testNameBoundaries(): void
    {
        self::assertNotNull(Rules::name('Ив'));
        self::assertNotNull(Rules::name(str_repeat('И', 31)));
        self::assertNull(Rules::name('Иван Иванов'));
        self::assertNull(Rules::name('Анна-Мария Петрова'));
        self::assertNotNull(Rules::name('Иван123'));
        self::assertNotNull(Rules::name('-Иван'));
        self::assertNotNull(Rules::name("Иван\nТестов"));
    }

    public function testPhone(): void
    {
        self::assertNull(Rules::phone('89991234567'));
        self::assertNotNull(Rules::phone('999123456'));
    }

    public function testEmail(): void
    {
        self::assertNull(Rules::email('user@example.com'));
        self::assertNotNull(Rules::email('not-an-email'));
        self::assertNotNull(Rules::email(str_repeat('a', 250) . '@example.com'));
    }

    public function testPassword(): void
    {
        self::assertNull(Rules::password('abcd1234'));
        self::assertNull(Rules::password('Пароль123'));
        self::assertNotNull(Rules::password('abc12'));
        self::assertNotNull(Rules::password('abcdefgh'));
        self::assertNotNull(Rules::password('12345678'));
        self::assertNotNull(Rules::password(str_repeat('a1', 65)));
    }

    public function testPasswordRepeat(): void
    {
        self::assertNull(Rules::passwordRepeat('abcd1234', 'abcd1234'));
        self::assertNotNull(Rules::passwordRepeat('abcd1234', 'abcd1235'));
    }

    public function testRequired(): void
    {
        self::assertNotNull(Rules::required('   '));
        self::assertNull(Rules::required('x'));
    }
}
