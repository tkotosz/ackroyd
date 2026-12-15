<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\Tunnel;
use Tkotosz\NoThrow\NoThrow;

/** RabbitMQ's admin page on a local port: the tunnel, and whether it was already open. */
final readonly class AdminPage
{
    #[NoThrow]
    public function __construct(public RabbitMq $rabbitMq, public Tunnel $tunnel, public bool $reused)
    {
    }

    #[NoThrow]
    public function url(): string
    {
        return "http://127.0.0.1:{$this->tunnel->localPort}/";
    }
}
