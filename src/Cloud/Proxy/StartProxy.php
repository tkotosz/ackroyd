<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\Error\TunnelFailed;
use Ackroyd\Core\Tunnel;
use Ackroyd\Core\Tunnels;
use RuntimeException;
use Tkotosz\NoThrow\NoThrow;

/**
 * A SOCKS proxy through the environment, in the background, on the port asked for or a free one.
 * A proxy already open through the same environment and instance (and on that port, when one is
 * asked for) is used again.
 */
final readonly class StartProxy
{
    public const string KIND = 'proxy';

    #[NoThrow]
    public function __construct(private Tunnels $tunnels)
    {
    }

    /** @throws RuntimeException when the tunnels can't be read or kept in ~/.ackroyd */
    public function __invoke(SshAddress $address): OpenedProxy|TunnelFailed|ToolMissing
    {
        $request = $address->request;
        foreach ($this->tunnels->all() as $open) {
            $tunnel = $open->tunnel;
            if (
                $open->alive
                && $tunnel->kind === self::KIND
                && $tunnel->target->options() === $request->target->options()
                && in_array($request->port, [null, $tunnel->localPort], true)
            ) {
                return new OpenedProxy($tunnel, true);
            }
        }
        $tunnel = $this->tunnels->openProxy($request->target, $address->address, $request->port);

        return $tunnel instanceof Tunnel ? new OpenedProxy($tunnel, false) : $tunnel;
    }
}
