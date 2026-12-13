<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Tkotosz\NoThrow\NoThrow;

/**
 * A tunnel Ackroyd started: a background SSH connection to an environment (its control master),
 * listening on a local port. Kept as `~/.ackroyd/tunnels/<id>.json`, its control socket beside.
 */
final readonly class Tunnel
{
    /**
     * @param string $kind what it opens: `proxy` (SOCKS), `rabbitmq` (the admin page)
     * @param string $address the SSH address it connects to (`user@host`)
     * @param string $openedAt when it was opened, ISO 8601 in UTC
     */
    #[NoThrow]
    public function __construct(
        public string $id,
        public string $kind,
        public Target $target,
        public string $address,
        public int $localPort,
        public string $openedAt,
    ) {
    }

    /** @return array<string, string|int|null> */
    #[NoThrow]
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'project' => $this->target->project,
            'environment' => $this->target->environment,
            'instance' => $this->target->instance,
            'address' => $this->address,
            'localPort' => $this->localPort,
            'openedAt' => $this->openedAt,
        ];
    }

    /**
     * @param array<mixed> $data what `toArray()` gave, read back from the file
     * @return self|null null when it isn't one
     */
    #[NoThrow]
    public static function fromArray(array $data): ?self
    {
        $id = $data['id'] ?? null;
        $kind = $data['kind'] ?? null;
        $address = $data['address'] ?? null;
        $openedAt = $data['openedAt'] ?? null;
        $port = $data['localPort'] ?? null;
        if (!is_string($id) || !is_string($kind) || !is_string($address) || !is_string($openedAt) || !is_int($port)) {
            return null;
        }

        return new self(
            $id,
            $kind,
            new Target(
                self::optional($data, 'project'),
                self::optional($data, 'environment'),
                self::optional($data, 'instance'),
            ),
            $address,
            $port,
            $openedAt,
        );
    }

    /** @param array<mixed> $data */
    #[NoThrow]
    private static function optional(array $data, string $key): ?string
    {
        return isset($data[$key]) && is_string($data[$key]) ? $data[$key] : null;
    }
}
