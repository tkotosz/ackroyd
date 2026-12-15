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

/** `cloud:logs:report <id>`: Magento's error report, from whichever node has it, printed. */
#[Command(
    'cloud:logs:report',
    'Finds an error report (var/report/<id>) on whichever node has it, and prints it',
    tags: [Kind::Read],
)]
final readonly class ShowReportCommand
{
    /** @return Pipeline<ShowReportInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ShowReportInput::class, 'cloud:logs:report command')
            ->pipe(FindReportNode::class)
            ->pipe(ShowReportFile::class)
            ->pipeError(ReportBadLogOptions::class)
            ->pipeError(ReportNoSuchReport::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
