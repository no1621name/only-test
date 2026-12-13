<?php

declare(strict_types=1);

namespace Only\Service;

use Only\Validation\Validator;

final class AuthOutcome
{
    private function __construct(
        public readonly ?int $userId,
        public readonly ?Validator $errors,
        public readonly array $globalErrors,
        public readonly ?int $retryAfter,
    ) {
    }

    public static function success(int $userId): self
    {
        return new self($userId, null, [], null);
    }

    public static function fields(Validator $errors): self
    {
        return new self(null, $errors, [], null);
    }

    public static function globalError(string $slot, string $message): self
    {
        return new self(null, null, [$slot => $message], null);
    }

    public static function blocked(int $retryAfter): self
    {
        return new self(
            null,
            null,
            ['rate_limited' => t('error.rate_limited', ['seconds' => $retryAfter])],
            $retryAfter,
        );
    }
}
