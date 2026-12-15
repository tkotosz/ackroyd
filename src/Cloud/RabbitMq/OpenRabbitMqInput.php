<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/**
 * `cloud:rabbitmq:open [-p <project>] [-e <environment>] [-I <instance>] [--port <port>] [--browser]
 * [--show-login] [--allow-production]`
 */
final readonly class OpenRabbitMqInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('One instance of a Pro cluster (1, 2, 3) to go through', shortcut: 'I')]
        public ?string $instance = null,
        #[Option('The local port (when not given: a free one); a fixed one keeps the browser\'s saved login')]
        public ?int $port = null,
        #[Option('Open the admin page in the browser')]
        public bool $browser = false,
        #[Option('Print the login (username and password) too; the browser keeps it once entered')]
        public bool $showLogin = false,
        #[Option('Go on on a production environment without asking (for scripts and agents)')]
        public bool $allowProduction = false,
    ) {
    }
}
