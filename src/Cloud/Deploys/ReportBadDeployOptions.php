<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Turnout\Console\Outcome;

/** Options given wrongly: used wrongly, exit code 2. */
final readonly class ReportBadDeployOptions
{
    public function __invoke(BadDeployOptions $bad): Outcome
    {
        return Outcome::invalid($bad->problems);
    }
}
