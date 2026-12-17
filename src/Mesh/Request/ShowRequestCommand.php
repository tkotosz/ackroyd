<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Request;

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
 * `mesh:logs:request <ray>`: one API Mesh request by its RayID (`aio api-mesh log-get`), read:
 * its calls to the sources (status, time, `x-request-id`), and its errors said short (a Fastly
 * error page by its title, node and XID), without changing `aio`'s selection.
 */
#[Command(
    'mesh:logs:request',
    'Shows one API Mesh request by its RayID: its calls to the sources and its errors',
    tags: [Kind::Read],
)]
final readonly class ShowRequestCommand
{
    /** @return Pipeline<ShowRequestInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ShowRequestInput::class, 'mesh:logs:request command')
            ->pipe(FindMesh::class)
            ->pipe(ShowRequest::class)
            ->pipeError(ReportNoSuchRequest::class)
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
