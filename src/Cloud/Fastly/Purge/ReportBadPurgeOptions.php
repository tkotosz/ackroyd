<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Turnout\Console\Outcome;

/** Options given wrongly: used wrongly, exit code 2. */
final readonly class ReportBadPurgeOptions
{
    public function __invoke(BadPurgeOptions $bad): Outcome
    {
        return Outcome::invalid($bad->problems);
    }
}
