<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Turnout\Console\Outcome;

/** Options given wrongly: used wrongly, exit code 2. */
final readonly class ReportBadLogOptions
{
    public function __invoke(BadLogOptions $bad): Outcome
    {
        return Outcome::invalid($bad->problems);
    }
}
