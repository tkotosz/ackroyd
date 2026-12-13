<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:fastly:vcl [--project] [--environment] [--snippets] [--diff]` */
final readonly class ShowVclInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('Write each snippet to its own file in this folder')]
        public ?string $snippets = null,
        #[Option('Fastly\'s diff between two versions: <from>..<to>')]
        public ?string $diff = null,
    ) {
    }
}
