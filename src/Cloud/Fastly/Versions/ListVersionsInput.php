<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Versions;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:fastly:versions [-p <project>] [-e <environment>] [--limit <n>]` */
final readonly class ListVersionsInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('How many of the latest versions')]
        public int $limit = 10,
    ) {
    }
}
