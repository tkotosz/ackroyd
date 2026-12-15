<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:logs:list [-p <project>] [-e <environment>] [-I <instance>]` */
final readonly class ListLogsInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('One instance of a Pro cluster (1, 2, 3); when not given: every node', shortcut: 'I')]
        public ?string $instance = null,
    ) {
    }
}
