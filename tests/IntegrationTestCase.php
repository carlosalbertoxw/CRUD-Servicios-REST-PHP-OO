<?php

declare(strict_types=1);

namespace Tests;

use App\Bootstrap\App;
use App\Http\Request;
use App\Http\Response;
use PHPUnit\Framework\TestCase;

/**
 * Base para los tests de integración: reinicia la BD a un estado conocido antes
 * de cada test y ofrece un helper para ejercitar la API vía App::handle().
 */
abstract class IntegrationTestCase extends TestCase
{
    protected App $app;

    protected function setUp(): void
    {
        TestDatabase::reset();
        $this->app = new App(dirname(__DIR__));
    }

    /** Fija una variable de entorno para la App que se construya después. */
    protected static function setEnv(string $key, string $value): void
    {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
    }

    /** Archivo donde PHPUnit captura el error_log() de la prueba en curso. */
    protected static function logFile(): string
    {
        return (string) ini_get('error_log');
    }

    /**
     * Líneas JSON escritas en el log durante la prueba. Las pruebas que esperan
     * logs llaman antes a expectErrorLog(); sin eso PHPUnit imprime lo capturado.
     *
     * @return list<array<string,mixed>>
     */
    protected static function logEntries(): array
    {
        $lines = file(self::logFile(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $entries = [];
        foreach ($lines as $line) {
            // error_log antepone fecha y hora a cada línea cuando escribe en un archivo.
            $start = strpos($line, '{');
            $entry = $start === false ? null : json_decode(substr($line, $start), true);
            if (is_array($entry)) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * Envía una petición a la aplicación y devuelve la respuesta.
     *
     * @param array<string,string>     $headers
     * @param array<string,mixed>|null $json
     * @param array<string,string>     $query
     */
    protected function send(
        string $method,
        string $path,
        array $headers = [],
        ?array $json = null,
        array $query = [],
    ): Response {
        $body = $json === null ? '' : (string) json_encode($json);

        return $this->app->handle(Request::create($method, $path, $query, $headers, $body));
    }

    /**
     * Igual que send() pero autenticado como Cliente A.
     *
     * @param array<string,mixed>|null $json
     * @param array<string,string>     $query
     */
    protected function sendAsA(
        string $method,
        string $path,
        ?array $json = null,
        array $query = [],
    ): Response {
        return $this->send($method, $path, ['X-Api-Key' => TestDatabase::KEY_A], $json, $query);
    }

    /** @return array<string,mixed> */
    protected function decode(Response $response): array
    {
        return json_decode($response->body, true) ?? [];
    }
}
