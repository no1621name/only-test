<?php

declare(strict_types=1);

namespace Only\Tests\Integration;

use Only\Repository\UserRepository;

final class UserRepositoryTest extends DatabaseTestCase
{
    private UserRepository $users;

    protected function setUp(): void
    {
        parent::setUp();
        $this->users = new UserRepository();
    }

    public function testCreateAndLookup(): void
    {
        $id = $this->createUser('Иван Тестов', '+79990001122', 'Ivan@Integration.test');

        self::assertNotSame(0, $id);

        $user = $this->users->findById($id);

        self::assertNotNull($user);
        self::assertSame('Иван Тестов', $user->name);
        self::assertSame('ivan@integration.test', $user->email);

        self::assertNotNull($this->users->findByEmail('IVAN@integration.test'));
        self::assertNotNull($this->users->findByPhone('+79990001122'));
        self::assertNull($this->users->findByPhone('+79990001123'));
    }

    public function testUniquenessChecksRespectExceptUserId(): void
    {
        $id = $this->createUser('Иван Тестов', '+79990001122', 'ivan@integration.test');

        self::assertTrue($this->users->emailExists('ivan@integration.test'));
        self::assertFalse($this->users->emailExists('ivan@integration.test', $id));
        self::assertFalse($this->users->phoneExists('+79990001122', $id));
        self::assertTrue($this->users->phoneExists('+79990001122'));
    }

    public function testUpdateProfileAndPassword(): void
    {
        $id = $this->createUser('Иван Тестов', '+79990001122', 'ivan@integration.test');

        $this->users->updateProfile($id, 'Иван Обновлённый', '+79990003344', 'ivan2@integration.test');

        $user = $this->users->findById($id);

        self::assertNotNull($user);
        self::assertSame('Иван Обновлённый', $user->name);
        self::assertSame('+79990003344', $user->phone);
        self::assertSame('ivan2@integration.test', $user->email);

        $this->users->updatePassword($id, password_hash('newSecret123', PASSWORD_ARGON2ID));

        $user = $this->users->findById($id);

        self::assertNotNull($user);
        self::assertTrue(password_verify('newSecret123', $user->passwordHash));
    }

    private function createUser(string $name, string $phone, string $email): int
    {
        return $this->users->create($name, $phone, $email, password_hash('secret123', PASSWORD_ARGON2ID));
    }
}
