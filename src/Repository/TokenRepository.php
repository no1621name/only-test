<?php

declare(strict_types=1);

namespace Only\Repository;

use Only\Database;
use Only\Model\TokenRecord;
use DateTimeImmutable;
use PDO;

final class TokenRepository
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::connection();
    }

    public function create(
        int $userId,
        string $type,
        string $tokenHash,
        DateTimeImmutable $expiresAt,
        ?int $replacedBy = null,
    ): int {
        $statement = $this->db->prepare(
            'INSERT INTO auth_tokens (user_id, token_hash, type, expires_at, replaced_by)
             VALUES (:user_id, :token_hash, :type, :expires_at, :replaced_by)
             RETURNING id',
        );
        $statement->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'type' => $type,
            'expires_at' => $expiresAt->format(DateTimeImmutable::ATOM),
            'replaced_by' => $replacedBy,
        ]);

        return intval($statement->fetchColumn());
    }

    public function findByHash(string $tokenHash, string $type): ?TokenRecord
    {
        $statement = $this->db->prepare(
            'SELECT * FROM auth_tokens WHERE token_hash = :hash AND type = :type LIMIT 1',
        );
        $statement->execute(['hash' => $tokenHash, 'type' => $type]);
        $row = $statement->fetch();

        return $row === false ? null : TokenRecord::fromRow($row);
    }

    public function findById(int $tokenId): ?TokenRecord
    {
        $statement = $this->db->prepare('SELECT * FROM auth_tokens WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $tokenId]);
        $row = $statement->fetch();

        return $row === false ? null : TokenRecord::fromRow($row);
    }

    public function claim(int $tokenId): bool
    {
        $statement = $this->db->prepare(
            "UPDATE auth_tokens SET revoked_at = now()
             WHERE id = :id AND type = 'refresh' AND revoked_at IS NULL",
        );
        $statement->execute(['id' => $tokenId]);

        return $statement->rowCount() === 1;
    }

    public function markReplaced(int $oldRefreshId, int $newRefreshId): void
    {
        $statement = $this->db->prepare(
            'UPDATE auth_tokens SET replaced_by = :new_id WHERE id = :old_id',
        );
        $statement->execute(['old_id' => $oldRefreshId, 'new_id' => $newRefreshId]);
    }

    public function revokeAllForUser(int $userId): void
    {
        $statement = $this->db->prepare(
            'UPDATE auth_tokens SET revoked_at = now()
             WHERE user_id = :id AND revoked_at IS NULL',
        );
        $statement->execute(['id' => $userId]);
    }

    public function deleteExpired(DateTimeImmutable $before): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM auth_tokens WHERE expires_at < :before',
        );
        $statement->execute(['before' => $before->format(DateTimeImmutable::ATOM)]);
    }
}
