<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:logs <log>`: a log by its short name (platform logs in /var/log, Magento's var/log/*.log)
 * from every node, merged by time; `--grep`, `--since`, `--level` filter on the server; rotated
 * and .gz files when `--since` reaches them; `--follow` keeps reading until Ctrl+C. A skeleton:
 * its steps are named, none is ported yet.
 */
#[Command(
    'cloud:logs',
    'Prints a log from every node, merged by time, each line prefixed with its node',
    tags: [Kind::Read],
)]
final readonly class ShowLogsCommand
{
    /** @return Pipeline<ShowLogsInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ShowLogsInput::class, 'cloud:logs command')
            ->pipe(FindLogFiles::class)
            ->pipe(ReadEveryNode::class)
            ->pipe(MergeByTime::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(SomethingBroke::class);
    }
}
