<?php

declare(strict_types=1);

namespace Only\Model;

use DateTimeImmutable;

final class TokenRecord
{
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly string $type,
        public readonly string $expiresAt,
        public readonly ?string $revokedAt,
        public readonly ?int $replacedBy,
    ) {
    }

    public static function fromRow(array $row): self
    {
        $revokedAt = $row['revoked_at'];

        return new self(
            intval($row['id']),
            intval($row['user_id']),
            strval($row['type']),
            strval($row['expires_at']),
            is_string($revokedAt) || $revokedAt === null ? $revokedAt : null,
            $row['replaced_by'] === null ? null : intval($row['replaced_by']),
        );
    }

    public function isRevoked(): bool
    {
        return $this->revokedAt !== null;
    }

    public function isExpired(DateTimeImmutable $now): bool
    {
        return new DateTimeImmutable($this->expiresAt) <= $now;
    }

    public function isValid(DateTimeImmutable $now): bool
    {
        return !$this->isRevoked() && !$this->isExpired($now);
    }
}
