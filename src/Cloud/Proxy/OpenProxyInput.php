<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:proxy:open [-p <project>] [-e <environment>] [-I <instance>] [--port <port>] [--allow-production]` */
final readonly class OpenProxyInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The project id (magento-cloud\'s, when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('One instance of a Pro cluster (1, 2, 3)', shortcut: 'I')]
        public ?string $instance = null,
        #[Option('The local port (when not given: a free one)')]
        public ?int $port = null,
        #[Option('Go on on a production environment without asking (for scripts and agents)')]
        public bool $allowProduction = false,
    ) {
    }
}
