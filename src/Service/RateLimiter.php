<?php

declare(strict_types=1);

namespace Only\Service;

use PDO;
use Only\Database;
use DateTimeImmutable;

final class RateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_MINUTES = 15;

    public static function attempt(
        string $scope,
        string $ip,
        ?string $identifier,
        int $maxAttempts = self::MAX_ATTEMPTS,
    ): array {
        $db = Database::connection();
        $buckets = self::buckets($scope, $ip, $identifier);
        $now = new DateTimeImmutable();
        $worst = ['retryAfter' => 0];

        foreach ($buckets as $bucket) {
            self::ensureBucket($db, $bucket);
            self::resetIfExpired($db, $bucket);

            $row = self::fetch($db, $bucket);

            if ($row === null) {
                continue;
            }

            $hits = (int) $row['hits'];

            if ($hits >= $maxAttempts) {
                $startedAt = new DateTimeImmutable((string) $row['window_started_at']);
                $elapsed = $now->getTimestamp() - $startedAt->getTimestamp();
                $retryAfter = max(0, self::WINDOW_MINUTES * 60 - $elapsed);
                $worst['retryAfter'] = max($worst['retryAfter'], $retryAfter);
            }
        }

        return [
            'allowed' => $worst['retryAfter'] === 0,
            'retryAfter' => $worst['retryAfter'],
        ];
    }

    public static function hit(string $scope, string $ip, ?string $identifier): void
    {
        $db = Database::connection();

        foreach (self::buckets($scope, $ip, $identifier) as $bucket) {
            self::ensureBucket($db, $bucket);
            $statement = $db->prepare(
                'UPDATE rate_limit_buckets SET hits = hits + 1 WHERE bucket = :bucket',
            );
            $statement->execute(['bucket' => $bucket]);
        }
    }

    public static function clear(string $scope, string $ip, ?string $identifier): void
    {
        $db = Database::connection();
        $statement = $db->prepare('DELETE FROM rate_limit_buckets WHERE bucket = :bucket');

        foreach (self::buckets($scope, $ip, $identifier) as $bucket) {
            $statement->execute(['bucket' => $bucket]);
        }
    }

    public static function gc(): void
    {
        $statement = Database::connection()->prepare(
            "DELETE FROM rate_limit_buckets WHERE window_started_at < now() - interval '1 hour'",
        );
        $statement->execute();
    }

    private static function buckets(string $scope, string $ip, ?string $identifier): array
    {
        $buckets = ["ip:{$ip}:{$scope}"];

        if ($identifier !== null && $identifier !== '') {
            $identHash = hash('sha256', mb_strtolower(trim($identifier)));
            $buckets[] = "ident:{$identHash}:{$scope}";
        }

        return $buckets;
    }

    private static function ensureBucket(PDO $db, string $bucket): void
    {
        $statement = $db->prepare(
            'INSERT INTO rate_limit_buckets (bucket, hits) VALUES (:bucket, 0)
             ON CONFLICT (bucket) DO NOTHING',
        );
        $statement->execute(['bucket' => $bucket]);
    }

    private static function resetIfExpired(PDO $db, string $bucket): void
    {
        $minutes = self::WINDOW_MINUTES;
        $statement = $db->prepare(
            "UPDATE rate_limit_buckets
             SET hits = 0, window_started_at = now()
             WHERE bucket = :bucket
               AND window_started_at <= now() - interval '{$minutes} minutes'",
        );
        $statement->execute(['bucket' => $bucket]);
    }

    private static function fetch(PDO $db, string $bucket): ?array
    {
        $statement = $db->prepare(
            'SELECT hits, window_started_at FROM rate_limit_buckets WHERE bucket = :bucket',
        );
        $statement->execute(['bucket' => $bucket]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }
}
