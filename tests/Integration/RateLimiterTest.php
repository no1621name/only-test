<?php

declare(strict_types=1);

namespace Only\Tests\Integration;

use Only\Service\RateLimiter;

final class RateLimiterTest extends DatabaseTestCase
{
    private string $scope = 'integration-login';
    private string $ip = '203.0.113.77';
    private string $identifier = 'blocked@integration.test';

    public function testAllowsUpToLimitThenBlocks(): void
    {
        $before = RateLimiter::attempt($this->scope, $this->ip, $this->identifier);
        self::assertTrue($before['allowed']);

        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($this->scope, $this->ip, $this->identifier);
        }

        $blocked = RateLimiter::attempt($this->scope, $this->ip, $this->identifier);

        self::assertFalse($blocked['allowed']);
        self::assertGreaterThan(0, $blocked['retryAfter']);
        self::assertLessThanOrEqual(900, $blocked['retryAfter']);
    }

    public function testClearRestoresAccess(): void
    {
        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($this->scope, $this->ip, $this->identifier);
        }

        RateLimiter::clear($this->scope, $this->ip, $this->identifier);

        self::assertTrue(RateLimiter::attempt($this->scope, $this->ip, $this->identifier)['allowed']);
    }

    public function testFailureCountsPerIpAndPerIdentifier(): void
    {
        $ipOnly = RateLimiter::attempt($this->scope, '203.0.113.78', null);

        self::assertTrue($ipOnly['allowed']);

        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($this->scope, '203.0.113.78', 'other@integration.test');
        }

        $sameIp = RateLimiter::attempt($this->scope, '203.0.113.78', 'another@integration.test');

        self::assertFalse($sameIp['allowed']);
    }
}
