<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Turnout\Console\Outcome;

/** Options that don't go together: used wrongly, exit code 2. */
final readonly class ReportBadVclOptions
{
    public function __invoke(BadVclOptions $bad): Outcome
    {
        return Outcome::invalid($bad->problems);
    }
}
