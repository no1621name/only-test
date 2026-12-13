<?php

declare(strict_types=1);

namespace Only\Repository;

use Only\Database;
use Only\Model\User;
use PDO;

final class UserRepository
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::connection();
    }

    public function findById(int $id): ?User
    {
        return $this->fetchBy('id', $id);
    }

    public function findByPhone(string $phone): ?User
    {
        return $this->fetchBy('phone', $phone);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->fetchBy('lower(email)', mb_strtolower(trim($email)));
    }

    public function phoneExists(string $phone, ?int $exceptUserId = null): bool
    {
        return $this->existsBy('phone', $phone, $exceptUserId);
    }

    public function emailExists(string $email, ?int $exceptUserId = null): bool
    {
        return $this->existsBy('lower(email)', mb_strtolower(trim($email)), $exceptUserId);
    }

    public function create(string $name, string $phone, string $email, string $passwordHash): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO users (name, phone, email, password_hash)
             VALUES (:name, :phone, :email, :password_hash)
             RETURNING id',
        );
        $statement->execute([
            'name' => $name,
            'phone' => $phone,
            'email' => mb_strtolower(trim($email)),
            'password_hash' => $passwordHash,
        ]);

        return intval($statement->fetchColumn());
    }

    public function updateProfile(int $id, string $name, string $phone, string $email): void
    {
        $statement = $this->db->prepare(
            'UPDATE users
             SET name = :name, phone = :phone, email = :email, updated_at = now()
             WHERE id = :id',
        );
        $statement->execute([
            'name' => $name,
            'phone' => $phone,
            'email' => mb_strtolower(trim($email)),
            'id' => $id,
        ]);
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $statement = $this->db->prepare(
            'UPDATE users SET password_hash = :hash, updated_at = now() WHERE id = :id',
        );
        $statement->execute(['hash' => $passwordHash, 'id' => $id]);
    }

    private function fetchRaw(string $column, int|string $value): ?array
    {
        $statement = $this->db->prepare("SELECT * FROM users WHERE {$column} = :value LIMIT 1");
        $statement->execute(['value' => $value]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    private function fetchBy(string $column, int|string $value): ?User
    {
        $row = $this->fetchRaw($column, $value);

        return $row === null ? null : User::fromRow($row);
    }

    private function existsBy(string $column, string $value, ?int $exceptUserId): bool
    {
        $sql = "SELECT 1 FROM users WHERE {$column} = :value";
        $params = ['value' => $value];

        if ($exceptUserId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptUserId;
        }

        $statement = $this->db->prepare($sql . ' LIMIT 1');
        $statement->execute($params);

        return $statement->fetchColumn() !== false;
    }
}
