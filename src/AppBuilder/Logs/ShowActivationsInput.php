<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/**
 * `appbuilder:logs [--project <project>] [-w <workspace>] [--org <org>] [--action <action>]
 * [--since <time>] [--until <time>] [--errors] [--logs] [--grep <regex>] [--limit <n>]`
 */
final readonly class ShowActivationsInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The App Builder project: its name, title or id, or a part of one (when not given: aio\'s)')]
        public ?string $project = null,
        #[Option('The workspace: its name or id, e.g. production, stage (when not given: aio\'s)', shortcut: 'w')]
        public ?string $workspace = null,
        #[Option('The organization: its name or id (when not given: ACKROYD_ADOBE_ORG, else aio\'s)')]
        public ?string $org = null,
        #[Option('Only this action: its name, package/action, or a part of one')]
        public ?string $action = null,
        #[Option('From this time, UTC (2026-12-14 08:00) or this long ago (90m, 2h, 1d)')]
        public ?string $since = null,
        #[Option('Up to this time, UTC, or this long ago')]
        public ?string $until = null,
        #[Option('Only the activations that failed')]
        public bool $errors = false,
        #[Option('Print their log lines (and a failed one\'s error) instead of the table')]
        public bool $logs = false,
        #[Option('Only the log entries matching this (a case-insensitive PCRE regular expression); prints log lines')]
        public ?string $grep = null,
        #[Option('How many activations: the latest ones (at most 200)')]
        public int $limit = 20,
    ) {
    }
}
