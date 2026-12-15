<?php

declare(strict_types=1);

namespace App\Log;

/**
 * Log estructurado: una línea JSON por evento en el log de errores (stderr del
 * contenedor), fácil de indexar en una plataforma de logs. Cada línea lleva el
 * identificador de la petición (el mismo de la cabecera X-Request-Id) para
 * correlacionar los eventos de una petición con lo que reporte el cliente.
 */
final class Logger
{
    public function __construct(private readonly string $requestId) {}

    /** @param array<string,mixed> $context campos adicionales del evento */
    public function log(string $level, string $message, array $context = []): void
    {
        error_log((string) json_encode(array_merge([
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'level' => $level,
            'service' => 'notes-api',
            'request_id' => $this->requestId,
            'message' => $message,
        ], $context), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
