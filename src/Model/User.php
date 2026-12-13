<?php

declare(strict_types=1);

namespace Only\Model;

final class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $phone,
        public readonly string $email,
        public readonly string $passwordHash,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            intval($row['id']),
            strval($row['name']),
            strval($row['phone']),
            strval($row['email']),
            strval($row['password_hash']),
        );
    }
}
