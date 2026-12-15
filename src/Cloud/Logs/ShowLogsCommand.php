<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Answer\ReportCloudCallFailed;
use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:logs <log>`: a Magento log by its name (var/log/<name>.log), a platform one as
 * `platform/<name>`, or a .log file under var/log/ or /var/log/ (nothing else: never
 * app/etc/env.php), from every node at once, merged by time, each line prefixed with
 * its node. Lines are grouped into entries (a stack trace stays with its message); `--grep`,
 * `--since` and `--level` filter whole entries on the server; rotated and .gz files are read
 * when `--since` reaches back into them; `--lines` keeps the last ones. `--follow` is not ported yet.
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
            ->pipe(CheckLogOptions::class)
            ->pipe(FindNodes::class)
            ->pipe(ReadEveryNode::class)
            ->pipe(MergeByTime::class)
            ->pipeError(ReportBadLogOptions::class)
            ->pipeError(ReportNoSuchLog::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
