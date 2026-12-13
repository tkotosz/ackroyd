<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `mesh:logs [--ray] [--since] [--until]` */
final readonly class ShowMeshLogsInput
{
    #[NoThrow]
    public function __construct(
        #[Option('One request, by its ray ID')]
        public ?string $ray = null,
        #[Option('From this time (2026-12-14 08:00, 2h)')]
        public ?string $since = null,
        #[Option('Up to this time')]
        public ?string $until = null,
    ) {
    }
}
