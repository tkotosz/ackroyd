<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Ackroyd\Core\Error\TunnelFailed;
use Ackroyd\Core\Error\TunnelNotFound;
use Ackroyd\Core\Tunnel;
use Ackroyd\Core\Tunnels;
use RuntimeException;

/** Closes the tunnel named, or every tunnel; a tunnel already down is only forgotten. */
final readonly class CloseTunnels
{
    public function __construct(private Tunnels $tunnels)
    {
    }

    /**
     * @return list<Tunnel>|TunnelNotFound|TunnelFailed the tunnels closed
     * @throws RuntimeException when ~/.ackroyd/tunnels can't be read or changed
     */
    public function __invoke(ChosenTunnels $chosen): array|TunnelNotFound|TunnelFailed
    {
        $ids = $chosen->all()
            ? array_map(static fn ($open): string => $open->tunnel->id, $this->tunnels->all())
            : [(string) $chosen->id];
        $closed = [];
        foreach ($ids as $id) {
            $tunnel = $this->tunnels->close($id);
            if (!$tunnel instanceof Tunnel) {
                return $tunnel;
            }
            $closed[] = $tunnel;
        }

        return $closed;
    }
}
