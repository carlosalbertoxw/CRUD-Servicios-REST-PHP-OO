<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Resuelve la IP real del cliente y el esquema (HTTP/HTTPS) cuando la API corre
 * detrás de un reverse proxy o balanceador que termina TLS.
 *
 * Solo se confía en las cabeceras X-Forwarded-For / X-Forwarded-Proto si la
 * conexión entrante viene de un proxy declarado como de confianza (IP o CIDR).
 * En caso contrario se usan los datos de la conexión directa.
 *
 * X-Forwarded-For se lee de derecha a izquierda: cada proxy agrega al final la
 * IP de quien se conectó a él, así que solo esa parte es confiable; lo que hay
 * a la izquierda puede venir escrito por el cliente. Así un cliente no puede
 * falsear su IP para saltarse el rate limiting.
 */
final class ClientIpResolver
{
    /** @var string[] */
    private array $trustedProxies;

    /** @param string[] $trustedProxies IPs o CIDRs de confianza */
    public function __construct(array $trustedProxies)
    {
        $this->trustedProxies = array_filter(array_map('trim', $trustedProxies));
    }

    /** @param ?string $csv IPs o CIDRs separados por coma */
    public static function fromConfigValue(?string $csv): self
    {
        return new self($csv === null || $csv === '' ? [] : explode(',', $csv));
    }

    public function resolve(Request $request): string
    {
        $remote = $request->remoteAddr;

        if (!$this->isTrusted($remote)) {
            return $remote;
        }

        $forwardedFor = $request->header('X-Forwarded-For');
        if ($forwardedFor === null || $forwardedFor === '') {
            return $remote;
        }

        // X-Forwarded-For: [lo que envió el cliente...], cliente, proxy1, proxy2.
        // Se saltan desde la derecha los proxies de confianza: la primera IP que
        // no lo es fue agregada por un proxy propio y es la del cliente. Un valor
        // que no es una IP corta el recorrido (no se confía en nada a su izquierda).
        $client = $remote;
        foreach (array_reverse(explode(',', $forwardedFor)) as $hop) {
            $hop = trim($hop);
            if (filter_var($hop, FILTER_VALIDATE_IP) === false) {
                break;
            }
            $client = $hop;
            if (!$this->isTrusted($hop)) {
                break;
            }
        }

        return $client;
    }

    /** ¿La petición original del cliente llegó por HTTPS? */
    public function isHttps(Request $request): bool
    {
        if ($request->https) {
            return true;
        }
        if (!$this->isTrusted($request->remoteAddr)) {
            return false;
        }

        return strtolower(trim((string) $request->header('X-Forwarded-Proto'))) === 'https';
    }

    private function isTrusted(string $ip): bool
    {
        foreach ($this->trustedProxies as $proxy) {
            if (str_contains($proxy, '/')) {
                if ($this->inCidr($ip, $proxy)) {
                    return true;
                }
            } elseif ($proxy === $ip) {
                return true;
            }
        }

        return false;
    }

    private function inCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr, 2);
        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        if ($ipLong === false || $subnetLong === false) {
            return false; // Solo IPv4; IPv6 se compara por igualdad exacta arriba.
        }
        $bits = (int) $bits;
        $mask = $bits === 0 ? 0 : (-1 << (32 - $bits));

        return ($ipLong & $mask) === ($subnetLong & $mask);
    }
}
