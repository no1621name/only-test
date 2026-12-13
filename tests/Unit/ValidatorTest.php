<?php

declare(strict_types=1);

namespace Only\Tests\Unit;

use Only\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testMessageMapTranslatesAndSubstitutesParams(): void
    {
        $validator = new Validator();
        $validator->add('name', 'validation.name.length', ['min' => 3, 'max' => 30]);
        $validator->add('email', 'error.email_taken');

        $map = $validator->messageMap();

        self::assertSame(
            ['Имя должно быть от 3 до 30 символов'],
            $map['name'],
        );
        self::assertSame(['Эта почта уже зарегистрирована'], $map['email']);
        self::assertArrayNotHasKey('phone', $map);
    }

    public function testFailsReflectsCollectedErrors(): void
    {
        $validator = new Validator();
        self::assertFalse($validator->fails());

        $validator->add('phone', 'error.phone_taken');
        self::assertTrue($validator->fails());
    }
}
