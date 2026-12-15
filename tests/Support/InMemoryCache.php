<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Cache\Cache;

/**
 * Cache en memoria para pruebas: se comporta como APCu dentro de un mismo
 * proceso (sin TTL real), así las pruebas no dependen de la extensión.
 */
final class InMemoryCache implements Cache
{
    /** @var array<string,mixed> */
    private array $values = [];

    public function fetch(string $key, bool &$found): mixed
    {
        $found = array_key_exists($key, $this->values);

        return $this->values[$key] ?? null;
    }

    public function store(string $key, mixed $value, int $ttlSeconds): void
    {
        $this->values[$key] = $value;
    }

    public function increment(string $key, int $ttlSeconds): int
    {
        $current = $this->values[$key] ?? 0;
        $this->values[$key] = (is_int($current) ? $current : 0) + 1;

        return $this->values[$key];
    }

    /** @return list<string> claves almacenadas */
    public function keys(): array
    {
        return array_keys($this->values);
    }
}
