<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\Target;
use SensitiveParameter;
use Tkotosz\NoThrow\NoThrow;

/** The environment's RabbitMQ, from its relationship: the host it reaches it on, and its login. */
final readonly class RabbitMq
{
    /** @param string $host as the environment resolves it: `localhost` on a Pro node */
    #[NoThrow]
    public function __construct(
        public OpenRabbitMqInput $input,
        public Target $target,
        public string $host,
        public string $username,
        #[SensitiveParameter]
        public string $password,
    ) {
    }
}
