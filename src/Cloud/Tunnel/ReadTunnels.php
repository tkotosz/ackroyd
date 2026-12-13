<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Ackroyd\Core\OpenTunnel;
use Ackroyd\Core\Tunnels;
use RuntimeException;
use Turnout\Console\NoInput;

/** Every tunnel Ackroyd started, each checked: up or not. */
final readonly class ReadTunnels
{
    public function __construct(private Tunnels $tunnels)
    {
    }

    /**
     * @return list<OpenTunnel>
     * @throws RuntimeException when ~/.ackroyd/tunnels can't be read
     */
    public function __invoke(NoInput $input): array
    {
        return $this->tunnels->all();
    }
}
