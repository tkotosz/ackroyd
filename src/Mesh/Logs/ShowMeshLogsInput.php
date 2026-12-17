<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/**
 * `mesh:logs [--since <time>] [--until <time>] [--requests] [--org <org>] [--project <project>]
 * [-w <workspace>]`
 */
final readonly class ShowMeshLogsInput
{
    #[NoThrow]
    public function __construct(
        #[Option('From this time, UTC (2026-12-14 08:00) or this long ago (90m, 2h, 1d); within the last 30 days')]
        public string $since = '30m',
        #[Option('Up to this time, UTC, or this long ago (when not given: a minute ago, the latest the logs reach)')]
        public ?string $until = null,
        #[Option(
            'One row per failed call of each failed request instead of the summary (for a ticket: with '
            . '--format csv)',
        )]
        public bool $requests = false,
        #[Option('The organization: its name or id (when not given: ACKROYD_ADOBE_ORG, else aio\'s)')]
        public ?string $org = null,
        #[Option(
            'The project holding the mesh: its name, title or id (when not given: ACKROYD_ADOBE_PROJECT, '
            . 'else aio\'s)',
        )]
        public ?string $project = null,
        #[Option('The workspace: its name or id, e.g. production, stage (when not given: aio\'s)', shortcut: 'w')]
        public ?string $workspace = null,
    ) {
    }
}
