<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Tkotosz\NoThrow\NoThrow;

/** RabbitMQ, and the SSH address it is reached through. */
final readonly class RabbitMqRoute
{
    #[NoThrow]
    public function __construct(public RabbitMq $rabbitMq, public string $address)
    {
    }
}
