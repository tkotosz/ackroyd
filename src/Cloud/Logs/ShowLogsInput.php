<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/**
 * `cloud:logs <log> [-p <project>] [-e <environment>] [-I <instance>] [--grep <regex>]
 * [--since <time>] [--level <level>] [--lines <n>] [--follow]`
 */
final readonly class ShowLogsInput
{
    #[NoThrow]
    public function __construct(
        #[Argument(
            'The log: a Magento one by its name (exception, system, cron, …: var/log/<name>.log), a platform '
            . 'one as platform/<name> (access, error, cron, php.access, deploy, …), or a .log file under '
            . 'var/log/ or /var/log/',
        )]
        public string $log,
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('One instance of a Pro cluster (1, 2, 3); when not given: every node', shortcut: 'I')]
        public ?string $instance = null,
        #[Option('Only entries matching this (a case-insensitive extended regular expression)')]
        public ?string $grep = null,
        #[Option('Only entries since this time, UTC (2026-12-14 08:00) or this long ago (90m, 2h, 1d)')]
        public ?string $since = null,
        #[Option('Only entries of this level and above (debug, info, notice, warning, error, critical, …)')]
        public ?string $level = null,
        #[Option('How many entries: the last ones, of every node together')]
        public int $lines = 100,
        #[Option('Keep printing new entries until Ctrl+C', shortcut: 'f')]
        public bool $follow = false,
    ) {
    }
}
