<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The environment's relationships have no RabbitMQ, or one without this property. */
final readonly class NoRabbitMq implements DomainError
{
    #[NoThrow]
    public function __construct(public Target $target, public string $property)
    {
    }
}
