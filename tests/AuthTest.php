<?php

declare(strict_types=1);

namespace Tests;

use App\Auth\ApiKeyAuthenticator;

final class AuthTest extends IntegrationTestCase
{
    public function testSinApiKeyDevuelve401(): void
    {
        $response = $this->send('GET', '/api/notes');

        self::assertSame(401, $response->status);
        self::assertSame('ApiKey', $response->headers['WWW-Authenticate']);
    }

    public function testApiKeyInvalidaDevuelve401(): void
    {
        $this->expectErrorLog(); // el intento fallido se registra
        $response = $this->send('GET', '/api/notes', ['X-Api-Key' => 'local-dev.mal']);

        self::assertSame(401, $response->status);
    }

    public function testApiKeyMalFormadaDevuelve401(): void
    {
        $response = $this->send('GET', '/api/notes', ['X-Api-Key' => 'sinpunto']);

        self::assertSame(401, $response->status);
    }

    public function testApiKeyValidaDevuelve200(): void
    {
        $response = $this->sendAsA('GET', '/api/notes');

        self::assertSame(200, $response->status);
    }

    public function testKeyIdMasLargoQueLaColumnaDevuelve401(): void
    {
        $keyId = str_repeat('k', ApiKeyAuthenticator::MAX_KEY_ID_LENGTH + 1);
        $response = $this->send('GET', '/api/notes', ['X-Api-Key' => $keyId . '.secreto']);

        self::assertSame(401, $response->status);
        self::assertSame([], self::logEntries(), 'se rechaza sin llegar a consultar la key');
    }

    public function testIntentoFallidoQuedaEnElLogConElIdDePeticion(): void
    {
        $this->expectErrorLog();
        $response = $this->send('GET', '/api/notes', ['X-Api-Key' => 'local-dev.secreto-incorrecto']);

        $entries = self::logEntries();
        self::assertCount(1, $entries);
        self::assertSame('info', $entries[0]['level']);
        self::assertSame('local-dev', $entries[0]['key_id']);
        self::assertSame($response->headers['X-Request-Id'], $entries[0]['request_id']);
        self::assertStringNotContainsString('secreto-incorrecto', (string) file_get_contents(self::logFile()));
    }
}
