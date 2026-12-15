<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Answer\ReportCloudCallFailed;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\AnswersQuestions;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Console\Terminal;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:logs <log>`: a Magento log by its name (var/log/<name>.log), a platform one as
 * `platform/<name>`, or a .log file under var/log/ or /var/log/ (nothing else: never
 * app/etc/env.php), from every node at once, merged by time, each line prefixed with
 * its node. Lines are grouped into entries (a stack trace stays with its message); `--grep`,
 * `--since` and `--level` filter whole entries on the server; rotated and .gz files are read
 * when `--since` reaches back into them; `--lines` keeps the last ones; `--follow` then prints
 * every node's new entries as they come, until Ctrl+C.
 *
 * @implements AnswersQuestions<ShowLogsInput>
 */
#[Command(
    'cloud:logs',
    'Prints a log from every node, merged by time, each line prefixed with its node; --follow keeps printing',
    tags: [Kind::Read],
)]
final readonly class ShowLogsCommand implements AnswersQuestions
{
    /** @return Pipeline<ShowLogsInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ShowLogsInput::class, 'cloud:logs command')
            ->pipe(CheckLogOptions::class)
            ->pipe(FindNodes::class)
            ->pipe(ReadEveryNode::class)
            ->pipe(MergeByTime::class)
            ->pipe(ShowOrFollow::class)
            ->pipeError(ReportBadLogOptions::class)
            ->pipeError(ReportNoSuchLog::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }

    /** A followed log's new lines, printed on the output as they come. */
    public function answers(Terminal $terminal, object $input): array
    {
        return [
            Answer::to(NewEntries::class, static function (NewEntries $new) use ($terminal): null {
                $terminal->writeln($new->lines);

                return null;
            }),
        ];
    }
}
