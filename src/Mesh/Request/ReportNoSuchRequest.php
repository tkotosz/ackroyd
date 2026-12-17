<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Request;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** No log of the request: why that can be, and where else to look, exit code NOT_FOUND. */
final readonly class ReportNoSuchRequest
{
    public function __invoke(NoSuchRequest $none): Outcome
    {
        return Outcome::failure(
            "No log of request $none->ray in the $none->mesh.",
            'Only recent requests are kept by their RayID, and the logs are sampled: try mesh:logs '
            . 'with --since and --until a few minutes around its time (any time of the last 30 days).',
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
