<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\Error\TunnelFailed;
use Ackroyd\Core\Tunnel;
use Ackroyd\Core\Tunnels;
use RuntimeException;

/** A SOCKS proxy through the environment, in the background, on a free local port. */
final readonly class StartProxy
{
    public function __construct(private Tunnels $tunnels)
    {
    }

    /** @throws RuntimeException when the tunnel can't be kept in ~/.ackroyd */
    public function __invoke(SshAddress $address): Tunnel|TunnelFailed|ToolMissing
    {
        return $this->tunnels->openProxy($address->target, $address->address);
    }
}
