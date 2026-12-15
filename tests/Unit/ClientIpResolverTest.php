<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\ClientIpResolver;
use App\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClientIpResolverTest extends TestCase
{
    private const PROXY = '10.0.0.5';

    private static function request(string $remote, ?string $forwardedFor = null, ?string $proto = null): Request
    {
        $headers = [];
        if ($forwardedFor !== null) {
            $headers['X-Forwarded-For'] = $forwardedFor;
        }
        if ($proto !== null) {
            $headers['X-Forwarded-Proto'] = $proto;
        }

        return Request::create('GET', '/api/notes', [], $headers, '', $remote);
    }

    public function testSinProxyDeConfianzaSeUsaLaIpDeLaConexion(): void
    {
        $resolver = new ClientIpResolver([]);

        self::assertSame('203.0.113.7', $resolver->resolve(self::request('203.0.113.7', '198.51.100.1')));
    }

    public function testUnClienteQueNoEsProxyNoPuedeFalsearSuIp(): void
    {
        $resolver = new ClientIpResolver([self::PROXY]);

        self::assertSame('203.0.113.7', $resolver->resolve(self::request('203.0.113.7', '198.51.100.1')));
    }

    public function testDetrasDeUnProxySeUsaLaIpQueAgregoElProxy(): void
    {
        $resolver = new ClientIpResolver([self::PROXY]);

        self::assertSame('203.0.113.7', $resolver->resolve(self::request(self::PROXY, '203.0.113.7')));
    }

    /** El proxy agrega la IP real al final; lo que el cliente escribió queda a la izquierda. */
    #[DataProvider('cabecerasFalseadas')]
    public function testLoQueElClienteEscribeEnXForwardedForSeIgnora(string $forwardedFor): void
    {
        $resolver = new ClientIpResolver([self::PROXY]);

        self::assertSame('203.0.113.7', $resolver->resolve(self::request(self::PROXY, $forwardedFor)));
    }

    /** @return iterable<string,array{string}> */
    public static function cabecerasFalseadas(): iterable
    {
        yield 'IP inventada' => ['198.51.100.1, 203.0.113.7'];
        yield 'varias IPs inventadas' => ['1.1.1.1, 2.2.2.2, 203.0.113.7'];
        yield 'valor que no es IP' => ['no-es-una-ip, 203.0.113.7'];
    }

    public function testSeSaltanVariosProxiesDeConfianza(): void
    {
        $resolver = new ClientIpResolver(['10.0.0.0/8']);

        self::assertSame(
            '203.0.113.7',
            $resolver->resolve(self::request('10.0.0.5', '198.51.100.1, 203.0.113.7, 10.1.2.3')),
        );
    }

    public function testUnValorInvalidoJuntoAlProxyNoSeUsa(): void
    {
        $resolver = new ClientIpResolver([self::PROXY]);

        self::assertSame(self::PROXY, $resolver->resolve(self::request(self::PROXY, '203.0.113.7, basura')));
    }

    public function testSoportaIpv6(): void
    {
        $resolver = new ClientIpResolver([self::PROXY]);

        self::assertSame('2001:db8::1', $resolver->resolve(self::request(self::PROXY, '2001:db8::1')));
    }

    public function testXForwardedProtoSoloCuentaDesdeUnProxyDeConfianza(): void
    {
        $resolver = new ClientIpResolver([self::PROXY]);

        self::assertTrue($resolver->isHttps(self::request(self::PROXY, null, 'https')));
        self::assertFalse($resolver->isHttps(self::request('203.0.113.7', null, 'https')));
    }
}
