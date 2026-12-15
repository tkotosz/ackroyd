<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Answer\ReportCloudCallFailed;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:logs:list`: the logs every node has (Magento's under var/log, the platform's), named as
 * `cloud:logs` takes them, with their size, last change and rotated files.
 */
#[Command(
    'cloud:logs:list',
    'Lists the logs on every node, named as cloud:logs takes them, with size, last change and rotated files',
    tags: [Kind::Read],
)]
final readonly class ListLogsCommand
{
    /** @return Pipeline<ListLogsInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ListLogsInput::class, 'cloud:logs:list command')
            ->pipe(ListEveryNode::class)
            ->pipe(ShowLogFiles::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
