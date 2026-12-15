<?php

declare(strict_types=1);

namespace App\Auth;

/** Resultado de un intento de autenticación por API key. */
final class AuthResult
{
    private function __construct(
        public readonly bool $authenticated,
        public readonly ?string $keyId,
        public readonly ?string $failureReason,
        /** key_id presentado en un intento fallido (para registrarlo), si se llegó a consultar. */
        public readonly ?string $attemptedKeyId = null,
    ) {}

    public static function success(string $keyId): self
    {
        return new self(true, $keyId, null);
    }

    /** Sin cabecera: no se presentaron credenciales. */
    public static function missing(): self
    {
        return new self(false, null, 'No se proporcionó una API key.');
    }

    /** Credenciales presentes pero inválidas. */
    public static function failed(string $reason, ?string $attemptedKeyId = null): self
    {
        return new self(false, null, $reason, $attemptedKeyId);
    }
}
