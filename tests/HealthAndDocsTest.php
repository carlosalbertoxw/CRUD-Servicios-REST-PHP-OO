<?php

declare(strict_types=1);

namespace Tests;

final class HealthAndDocsTest extends IntegrationTestCase
{
    public function testLiveEsAnonimoYResponde200(): void
    {
        $response = $this->send('GET', '/health/live');

        self::assertSame(200, $response->status);
        self::assertSame('Healthy', $this->decode($response)['status']);
    }

    public function testReadyComprueaLaBaseDeDatos(): void
    {
        $response = $this->send('GET', '/health/ready');

        self::assertSame(200, $response->status);
        self::assertSame('Healthy', $this->decode($response)['checks']['mysql']);
    }

    public function testOpenapiEsAnonimoYEsJsonValido(): void
    {
        $response = $this->send('GET', '/openapi.json');

        self::assertSame(200, $response->status);
        $spec = json_decode($response->body, true);
        self::assertSame('3.1.0', $spec['openapi']);
        self::assertArrayHasKey('/api/notes', $spec['paths']);
    }

    public function testCadaRutaEstaDocumentadaEnLaSpec(): void
    {
        $spec = json_decode($this->send('GET', '/openapi.json')->body, true);

        foreach ($this->app->routes() as $route) {
            if (in_array($route->pattern, ['/openapi.json', '/docs'], true)) {
                continue;
            }
            // {id:\d+} en el router equivale a {id} en OpenAPI.
            $path = (string) preg_replace('#\{(\w+):[^}]+\}#', '{$1}', $route->pattern);
            self::assertArrayHasKey($path, $spec['paths'], "Falta {$path} en openapi.json");
            self::assertArrayHasKey(
                strtolower($route->method),
                $spec['paths'][$path],
                "Falta {$route->method} {$path} en openapi.json",
            );
        }
    }

    public function testTodaRespuestaIncluyeLasCabecerasDeSeguridad(): void
    {
        $headers = $this->send('GET', '/health/live')->headers;

        self::assertSame('nosniff', $headers['X-Content-Type-Options']);
        self::assertSame("frame-ancestors 'none'", $headers['Content-Security-Policy']);
        self::assertSame('no-referrer', $headers['Referrer-Policy']);
    }

    public function testCadaRespuestaLlevaUnIdDePeticionDistinto(): void
    {
        $first = $this->send('GET', '/health/live')->headers['X-Request-Id'];
        $second = $this->send('GET', '/health/live', ['X-Request-Id' => 'valor-del-cliente'])->headers['X-Request-Id'];

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $first);
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $second);
        self::assertNotSame($first, $second);
    }

    public function testDocsEsAnonimoYSirveHtml(): void
    {
        $response = $this->send('GET', '/docs');

        self::assertSame(200, $response->status);
        self::assertStringContainsString('text/html', $response->headers['Content-Type']);
    }
}
