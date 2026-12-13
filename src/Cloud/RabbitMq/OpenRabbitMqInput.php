<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:rabbitmq:open [--project] [--environment] [--browser]` */
final readonly class OpenRabbitMqInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('Open the admin page in the browser')]
        public bool $browser = false,
    ) {
    }
}
