<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Recent;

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
 * `mesh:logs:recent`: a workspace's API Mesh's recent requests (RayID, time, status, level), as
 * `aio api-mesh log-list` lists them, without changing `aio`'s selection.
 */
#[Command(
    'mesh:logs:recent',
    'Lists API Mesh\'s recent requests: RayID, time, status, level',
    tags: [Kind::Read],
)]
final readonly class ShowRecentCommand
{
    /** @return Pipeline<ShowRecentInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ShowRecentInput::class, 'mesh:logs:recent command')
            ->pipe(FindMesh::class)
            ->pipe(ShowRecent::class)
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
