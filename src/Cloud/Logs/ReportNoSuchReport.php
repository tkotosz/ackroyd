<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** No node has the report: exit code NOT_FOUND. */
final readonly class ReportNoSuchReport
{
    public function __invoke(NoSuchReport $none): Outcome
    {
        return Outcome::failure(
            "No report $none->id on " . ($none->nodes === 1 ? 'the node' : "any of the $none->nodes nodes") . '.',
            'Is it the environment the error page was on? Reports are removed after a while (var/report is cleaned).',
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
