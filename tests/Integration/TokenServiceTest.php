<?php

declare(strict_types=1);

namespace Only\Tests\Integration;

use Only\Service\TokenService;
use Only\Repository\TokenRepository;
use Only\Repository\UserRepository;
use DateTimeImmutable;

final class TokenServiceTest extends DatabaseTestCase
{
    private TokenService $tokens;
    private UserRepository $users;
    private TokenRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tokens = new TokenService();
        $this->users = new UserRepository();
        $this->repository = new TokenRepository();

        $_COOKIE = [];
    }

    public function testAccessCookieResolvesUser(): void
    {
        $userId = $this->createUser();
        $this->setAccessCookie($userId);

        $user = $this->tokens->resolveUser();

        self::assertNotNull($user);
        self::assertSame($userId, $user->id);
    }

    public function testRefreshRotationIssuesNewPairAndRevokesOld(): void
    {
        $userId = $this->createUser();
        $raw = 'refresh-raw-token';
        $hash = hash('sha256', $raw);

        $this->repository->create(
            $userId,
            'refresh',
            $hash,
            (new DateTimeImmutable())->modify('+30 days'),
        );

        $_COOKIE[TokenService::REFRESH_COOKIE] = $raw;

        $user = $this->tokens->resolveUser();

        self::assertNotNull($user);

        $old = $this->repository->findByHash($hash, 'refresh');

        self::assertNotNull($old);
        self::assertNotNull($old->revokedAt);
        self::assertNotNull($old->replacedBy);

        $active = $this->activeTokenCount($userId);

        self::assertSame(2, $active);
    }

    public function testImmediateReplayAfterRotationGetsFreshPairWithinGrace(): void
    {
        $userId = $this->createUser();
        $raw = 'refresh-raw-token';
        $hash = hash('sha256', $raw);

        $this->repository->create(
            $userId,
            'refresh',
            $hash,
            (new DateTimeImmutable())->modify('+30 days'),
        );

        $_COOKIE[TokenService::REFRESH_COOKIE] = $raw;
        self::assertNotNull($this->tokens->resolveUser());

        $_COOKIE[TokenService::REFRESH_COOKIE] = $raw;

        self::assertNotNull($this->tokens->resolveUser());
    }

    public function testReplayAfterGracePeriodKillsAllTokens(): void
    {
        $userId = $this->createUser();
        $raw = 'refresh-raw-token';
        $hash = hash('sha256', $raw);

        $this->repository->create(
            $userId,
            'refresh',
            $hash,
            (new DateTimeImmutable())->modify('+30 days'),
        );

        $_COOKIE[TokenService::REFRESH_COOKIE] = $raw;
        self::assertNotNull($this->tokens->resolveUser());

        $db = \Only\Database::connection();
        $db->prepare("UPDATE auth_tokens SET revoked_at = now() - interval '2 minutes' WHERE token_hash = :hash")
            ->execute(['hash' => $hash]);

        $_COOKIE[TokenService::REFRESH_COOKIE] = $raw;

        self::assertNull($this->tokens->resolveUser());
        self::assertSame(0, $this->activeTokenCount($userId));
    }

    public function testReplayOfExplicitlyRevokedTokensGetsNoGrace(): void
    {
        $userId = $this->createUser();
        $raw = 'refresh-raw-token';
        $hash = hash('sha256', $raw);

        $this->repository->create(
            $userId,
            'refresh',
            $hash,
            (new DateTimeImmutable())->modify('+30 days'),
        );

        $_COOKIE[TokenService::REFRESH_COOKIE] = $raw;
        self::assertNotNull($this->tokens->resolveUser());

        $this->tokens->revokeAll($userId);

        $_COOKIE[TokenService::REFRESH_COOKIE] = $raw;

        self::assertNull($this->tokens->resolveUser());
        self::assertSame(0, $this->activeTokenCount($userId));
    }

    public function testLogoutRevokesEverything(): void
    {
        $userId = $this->createUser();

        $this->setAccessCookie($userId);

        $raw = 'refresh-raw-token';

        $this->repository->create(
            $userId,
            'refresh',
            hash('sha256', $raw),
            (new DateTimeImmutable())->modify('+30 days'),
        );

        $_COOKIE[TokenService::REFRESH_COOKIE] = $raw;

        $this->tokens->logout();

        self::assertSame(0, $this->activeTokenCount($userId));
    }

    private function createUser(): int
    {
        return $this->users->create(
            'Иван Тестов',
            '+799900' . random_int(10000, 99999),
            'token' . random_int(100000, 999999) . '@integration.test',
            password_hash('secret123', PASSWORD_ARGON2ID),
        );
    }

    private function setAccessCookie(int $userId): void
    {
        $raw = 'access-raw-token';

        $this->repository->create(
            $userId,
            'access',
            hash('sha256', $raw),
            (new DateTimeImmutable())->modify('+15 minutes'),
        );

        $_COOKIE[TokenService::ACCESS_COOKIE] = $raw;
    }

    private function activeTokenCount(int $userId): int
    {
        $statement = \Only\Database::connection()->prepare(
            'SELECT COUNT(*) FROM auth_tokens WHERE user_id = :id AND revoked_at IS NULL',
        );
        $statement->execute(['id' => $userId]);

        return intval($statement->fetchColumn());
    }
}
