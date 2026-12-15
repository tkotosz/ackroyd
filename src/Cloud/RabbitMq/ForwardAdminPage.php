<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\Error\TunnelFailed;
use Ackroyd\Core\Tunnel;
use Ackroyd\Core\Tunnels;
use RuntimeException;
use Tkotosz\NoThrow\NoThrow;

/**
 * A local port forwarded to the admin page, port 15672 on RabbitMQ's host (`ssh -L`), kept as a
 * tunnel like the proxy. A tunnel already open to the same environment (and port, when one is
 * given) is used again, so running the command again only says the login again.
 */
final readonly class ForwardAdminPage
{
    public const int ADMIN_PORT = 15672;
    public const string KIND = 'rabbitmq';

    #[NoThrow]
    public function __construct(private Tunnels $tunnels)
    {
    }

    /** @throws RuntimeException when the tunnels can't be read or kept in ~/.ackroyd */
    public function __invoke(RabbitMqRoute $route): AdminPage|TunnelFailed|ToolMissing
    {
        $rabbitMq = $route->rabbitMq;
        foreach ($this->tunnels->all() as $open) {
            $tunnel = $open->tunnel;
            if (
                $open->alive
                && $tunnel->kind === self::KIND
                && $tunnel->target->options() === $rabbitMq->target->options()
                && in_array($rabbitMq->input->port, [null, $tunnel->localPort], true)
            ) {
                return new AdminPage($rabbitMq, $tunnel, true);
            }
        }
        $tunnel = $this->tunnels->forward(
            self::KIND,
            $rabbitMq->target,
            $route->address,
            $rabbitMq->host,
            self::ADMIN_PORT,
            $rabbitMq->input->port,
        );

        return $tunnel instanceof Tunnel ? new AdminPage($rabbitMq, $tunnel, false) : $tunnel;
    }
}
