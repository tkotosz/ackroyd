<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:logs <log> [--project] [--environment] [--grep] [--since] [--level] [--follow]` */
final readonly class ShowLogsInput
{
    #[NoThrow]
    public function __construct(
        #[Argument('The log\'s short name: exception, system, debug, access, error, cron, …')]
        public string $log,
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('Only lines matching this (a regular expression)')]
        public ?string $grep = null,
        #[Option('Only lines since this time (2026-12-14 08:00, 1h)')]
        public ?string $since = null,
        #[Option('Only this level and above (Magento logs)')]
        public ?string $level = null,
        #[Option('Keep printing new lines until Ctrl+C', shortcut: 'f')]
        public bool $follow = false,
    ) {
    }
}
