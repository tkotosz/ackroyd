<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:fastly:purge [--project] [--environment] [--url] [--key] [--all] [--production]` */
final readonly class PurgeFastlyInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('The URL to purge')]
        public ?string $url = null,
        #[Option('The surrogate key to purge')]
        public ?string $key = null,
        #[Option('Purge everything')]
        public bool $all = false,
        #[Option('Allow it on a production environment (asks to confirm in a terminal)')]
        public bool $production = false,
    ) {
    }
}
