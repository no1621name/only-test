<?php

declare(strict_types=1);

namespace Only\Service;

use Only\Config;
use Only\Database;
use Only\Model\TokenRecord;
use Only\Model\User;
use Only\Repository\TokenRepository;
use Only\Repository\UserRepository;
use Only\Request;
use DateTimeImmutable;

final class TokenService
{
    public const ACCESS_COOKIE = 'only_at';
    public const REFRESH_COOKIE = 'only_rt';

    private const ACCESS_TTL = 900;
    private const REFRESH_TTL = 2592000;
    private const REPLAY_GRACE_SECONDS = 60;

    private TokenRepository $tokens;
    private UserRepository $users;

    public function __construct(
        ?TokenRepository $tokens = null,
        ?UserRepository $users = null,
    ) {
        $this->tokens = $tokens ?? new TokenRepository();
        $this->users = $users ?? new UserRepository();
    }

    public function issue(int $userId): void
    {
        $this->sendCookies(...$this->issueReplacing($userId, null));
    }

    public function issueReplacing(int $userId, ?int $oldRefreshId): array
    {
        $now = new DateTimeImmutable();

        $accessRaw = $this->randomToken();
        $refreshRaw = $this->randomToken();

        $this->tokens->create(
            $userId,
            'access',
            $this->hash($accessRaw),
            $now->modify('+' . self::ACCESS_TTL . ' seconds'),
        );

        $newRefreshId = $this->tokens->create(
            $userId,
            'refresh',
            $this->hash($refreshRaw),
            $now->modify('+' . self::REFRESH_TTL . ' seconds'),
        );

        if ($oldRefreshId !== null) {
            $this->tokens->markReplaced($oldRefreshId, $newRefreshId);
        }

        return [$accessRaw, $refreshRaw];
    }

    public function resolveUser(): ?User
    {
        $access = Request::cookie(self::ACCESS_COOKIE);

        if (is_string($access) && $access !== '') {
            $token = $this->tokens->findByHash($this->hash($access), 'access');

            if ($token !== null && $token->isValid(new DateTimeImmutable())) {
                return $this->users->findById($token->userId);
            }
        }

        $refresh = Request::cookie(self::REFRESH_COOKIE);

        if ($refresh === null || $refresh === '') {
            return null;
        }

        $token = $this->tokens->findByHash($this->hash($refresh), 'refresh');

        if ($token === null) {
            return null;
        }

        $now = new DateTimeImmutable();

        if (!$token->isValid($now)) {
            return $this->handleInvalidRefresh($token, $now);
        }

        $user = $this->users->findById($token->userId);

        if ($user === null) {
            $this->clearCookies();

            return null;
        }

        $db = Database::connection();
        $db->beginTransaction();

        if (!$this->tokens->claim($token->id)) {
            $db->rollBack();

            $refetched = $this->tokens->findByHash($this->hash($refresh), 'refresh') ?? $token;

            return $this->handleInvalidRefresh($refetched, $now);
        }

        $pair = $this->issueReplacing($user->id, $token->id);
        $db->commit();
        $this->sendCookies(...$pair);

        return $user;
    }

    private function handleInvalidRefresh(TokenRecord $token, DateTimeImmutable $now): ?User
    {
        if ($token->isRevoked() && $this->withinRotationGrace($token, $now)) {
            $user = $this->users->findById($token->userId);

            if ($user !== null) {
                error_log('only: refresh grace re-issue user=' . $user->id);
                $this->issue($user->id);

                return $user;
            }

            $this->clearCookies();

            return null;
        }

        if ($token->isRevoked()) {
            error_log('only: refresh replay revoke user=' . $token->userId);
            $this->tokens->revokeAllForUser($token->userId);
        }

        $this->clearCookies();

        return null;
    }

    private function withinRotationGrace(TokenRecord $token, DateTimeImmutable $now): bool
    {
        if ($token->replacedBy === null || $token->revokedAt === null) {
            return false;
        }

        $successor = $this->tokens->findById($token->replacedBy);

        if ($successor === null || !$successor->isValid($now)) {
            return false;
        }

        $revokedAt = new DateTimeImmutable($token->revokedAt);

        return $now->getTimestamp() - $revokedAt->getTimestamp() <= self::REPLAY_GRACE_SECONDS;
    }

    public function logout(): void
    {
        $refresh = Request::cookie(self::REFRESH_COOKIE);

        if (is_string($refresh) && $refresh !== '') {
            $token = $this->tokens->findByHash($this->hash($refresh), 'refresh');

            if ($token !== null && $token->isValid(new DateTimeImmutable())) {
                $this->tokens->revokeAllForUser($token->userId);
            }
        }

        $this->clearCookies();
    }

    public function revokeAll(int $userId): void
    {
        $this->tokens->revokeAllForUser($userId);
    }

    private function randomToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    private function hash(string $raw): string
    {
        return hash('sha256', $raw);
    }

    private function sendCookies(string $accessRaw, string $refreshRaw): void
    {
        $base = ['path' => '/', 'secure' => Config::secureCookies(), 'httponly' => true, 'samesite' => 'Lax'];
        $now = time();

        setcookie(self::ACCESS_COOKIE, $accessRaw, $base + ['expires' => $now + self::ACCESS_TTL]);
        setcookie(self::REFRESH_COOKIE, $refreshRaw, $base + ['expires' => $now + self::REFRESH_TTL]);
    }

    private function clearCookies(): void
    {
        $base = ['path' => '/', 'secure' => Config::secureCookies(), 'httponly' => true, 'samesite' => 'Lax'];

        setcookie(self::ACCESS_COOKIE, '', $base + ['expires' => time() - 3600]);
        setcookie(self::REFRESH_COOKIE, '', $base + ['expires' => time() - 3600]);
    }
}
