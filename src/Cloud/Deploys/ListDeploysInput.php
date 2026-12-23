<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:deploys [-p <project>] [-e <environment>] [--limit <n>] [--failed]` */
final readonly class ListDeploysInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('How many: the latest ones (1 to 100)')]
        public int $limit = 10,
        #[Option('Only the deploys that failed')]
        public bool $failed = false,
    ) {
    }
}
