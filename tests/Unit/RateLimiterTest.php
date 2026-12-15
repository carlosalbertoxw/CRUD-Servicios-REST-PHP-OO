<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cache\NullCache;
use App\RateLimit\RateLimiter;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryCache;

final class RateLimiterTest extends TestCase
{
    public function testPermiteHastaElLimiteYLuegoRechaza(): void
    {
        $limiter = new RateLimiter(new InMemoryCache(), 2, 60);

        self::assertTrue($limiter->check('203.0.113.7')->allowed);
        self::assertTrue($limiter->check('203.0.113.7')->allowed);

        $rejected = $limiter->check('203.0.113.7');
        self::assertFalse($rejected->allowed);
        self::assertGreaterThanOrEqual(1, $rejected->retryAfterSeconds);
        self::assertLessThanOrEqual(60, $rejected->retryAfterSeconds);
    }

    public function testCadaIpTieneSuPropiaCuota(): void
    {
        $limiter = new RateLimiter(new InMemoryCache(), 1, 60);

        self::assertTrue($limiter->check('203.0.113.7')->allowed);
        self::assertFalse($limiter->check('203.0.113.7')->allowed);
        self::assertTrue($limiter->check('203.0.113.8')->allowed);
    }

    public function testLaClaveIncluyeLaVentanaParaQueSeRenueve(): void
    {
        $cache = new InMemoryCache();
        (new RateLimiter($cache, 10, 60))->check('203.0.113.7');

        self::assertSame(['rl:203.0.113.7:' . intdiv(time(), 60)], $cache->keys());
    }

    public function testSinCacheCompartidoNoBloquea(): void
    {
        $limiter = new RateLimiter(new NullCache(), 1, 60);

        for ($i = 0; $i < 5; $i++) {
            self::assertTrue($limiter->check('203.0.113.7')->allowed);
        }
    }
}
