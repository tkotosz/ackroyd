<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\ProxyRun;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/**
 * `cloud:proxy:run [-p <project>] [-e <environment>] [-I <instance>] [--port <port>]
 * [--allow-production] -- <program> [<argument>...]`
 */
final readonly class RunThroughProxyInput
{
    /** @param list<string> $program */
    #[NoThrow]
    public function __construct(
        #[Argument('The command to run through the proxy, after -- (e.g. -- curl https://example.com/)')]
        public array $program,
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('One instance of a Pro cluster (1, 2, 3); each has its own outbound IP', shortcut: 'I')]
        public ?string $instance = null,
        #[Option('The local port of the proxy (when not given: a free one)')]
        public ?int $port = null,
        #[Option('Go on on a production environment without asking (for scripts and agents)')]
        public bool $allowProduction = false,
    ) {
    }
}
