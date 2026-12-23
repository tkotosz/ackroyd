<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:deploys:log [<id>] [-p <project>] [-e <environment>] [--lines <n>]` */
final readonly class ShowDeployLogInput
{
    #[NoThrow]
    public function __construct(
        #[Argument('The deploy\'s id, as cloud:deploys lists it (when not given: the latest deploy)')]
        public string $id = '',
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('How many lines of the log: the last ones, where a failure is said')]
        public int $lines = 100,
    ) {
    }
}
