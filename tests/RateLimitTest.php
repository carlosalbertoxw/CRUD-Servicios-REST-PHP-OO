<?php

declare(strict_types=1);

namespace Tests;

use App\Bootstrap\App;
use App\Http\Request;
use Tests\Support\InMemoryCache;

/**
 * Rate limiting de extremo a extremo, con un cache en memoria (no depende de que
 * APCu esté habilitado en la CLI).
 */
final class RateLimitTest extends IntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::setEnv('RATE_LIMIT_PERMIT', '2');
        $this->app = new App(dirname(__DIR__), new InMemoryCache());
    }

    protected function tearDown(): void
    {
        self::setEnv('RATE_LIMIT_PERMIT', '1000000');
        parent::tearDown();
    }

    public function testAlSuperarElLimiteDevuelve429ConRetryAfter(): void
    {
        $first = $this->sendAsA('GET', '/api/notes');
        $second = $this->sendAsA('GET', '/api/notes');
        $limited = $this->sendAsA('GET', '/api/notes');

        self::assertSame(200, $first->status);
        self::assertSame(200, $second->status);

        self::assertSame(429, $limited->status);
        self::assertGreaterThanOrEqual(1, (int) $limited->headers['Retry-After']);
        self::assertStringStartsWith('application/problem+json', $limited->headers['Content-Type']);
    }

    public function testLosHealthChecksNoConsumenCuota(): void
    {
        for ($i = 0; $i < 5; $i++) {
            self::assertSame(200, $this->send('GET', '/health/live')->status);
        }

        self::assertSame(200, $this->sendAsA('GET', '/api/notes')->status);
    }

    public function testLaCuotaEsPorIp(): void
    {
        $this->sendAsA('GET', '/api/notes');
        $this->sendAsA('GET', '/api/notes');

        $otherIp = $this->app->handle(Request::create(
            'GET',
            '/api/notes',
            [],
            ['X-Api-Key' => TestDatabase::KEY_A],
            '',
            '203.0.113.9',
        ));

        self::assertSame(200, $otherIp->status);
    }
}
