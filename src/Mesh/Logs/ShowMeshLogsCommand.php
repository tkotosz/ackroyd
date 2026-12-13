<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `mesh:logs`: recent requests, one request by its ray ID, or a time range; fetched in windows of
 * 30 minutes at most, the API's limit. Edge meshes only. A skeleton: its steps are named, none is
 * ported yet.
 */
#[Command(
    'mesh:logs',
    'Prints API Mesh\'s recent requests, one request by its ray ID, or a time range (edge meshes)',
    tags: [Kind::Read],
)]
final readonly class ShowMeshLogsCommand
{
    /** @return Pipeline<ShowMeshLogsInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ShowMeshLogsInput::class, 'mesh:logs command')
            ->pipe(UseAioLogin::class)
            ->pipe(FetchInWindows::class)
            ->pipe(ShowRequests::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(SomethingBroke::class);
    }
}
