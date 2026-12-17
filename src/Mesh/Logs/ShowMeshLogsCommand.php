<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Answer\ReportAdobeCallFailed;
use Ackroyd\Answer\ReportAdobeNotFound;
use Ackroyd\Answer\ReportAdobeNotNamed;
use Ackroyd\Answer\ReportAioFailed;
use Ackroyd\Answer\ReportNoMesh;
use Ackroyd\Answer\ReportNotLoggedIn;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `mesh:logs`: what failed in a workspace's API Mesh over a time (the last 30 minutes unless
 * `--since` / `--until` say otherwise; any time of the last 30 days), read from its log files
 * (`aio api-mesh log-get-bulk`, 30 minutes at most at a time) and summed up: the failed calls to
 * the sources, the errors, the operations. The files are read in memory and let go, never
 * written, and `aio`'s selection is never changed.
 */
#[Command(
    'mesh:logs',
    'Sums up what failed in API Mesh over a time: failed source calls, errors, operations',
    tags: [Kind::Read],
)]
final readonly class ShowMeshLogsCommand
{
    /** @return Pipeline<ShowMeshLogsInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ShowMeshLogsInput::class, 'mesh:logs command')
            ->pipe(CheckWindow::class)
            ->pipe(FindMesh::class)
            ->pipe(ReadLogs::class)
            ->pipe(ShowSummary::class)
            ->pipeError(ReportBadMeshLogOptions::class)
            ->pipeError(ReportNotLoggedIn::class)
            ->pipeError(ReportAioFailed::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportAdobeNotNamed::class)
            ->pipeError(ReportAdobeNotFound::class)
            ->pipeError(ReportNoMesh::class)
            ->pipeError(ReportAdobeCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
