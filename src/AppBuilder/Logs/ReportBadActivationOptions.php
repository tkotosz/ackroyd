<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Turnout\Console\Outcome;

/** Options given wrongly: used wrongly, exit code 2. */
final readonly class ReportBadActivationOptions
{
    public function __invoke(BadActivationOptions $bad): Outcome
    {
        return Outcome::invalid($bad->problems);
    }
}
