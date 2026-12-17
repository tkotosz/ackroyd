<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Turnout\Console\Outcome;

/** Options given wrongly: used wrongly, exit code 2. */
final readonly class ReportBadMeshLogOptions
{
    public function __invoke(BadMeshLogOptions $bad): Outcome
    {
        return Outcome::invalid($bad->problems);
    }
}
