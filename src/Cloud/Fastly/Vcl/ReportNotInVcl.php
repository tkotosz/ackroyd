<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** A subroutine not in the VCL, or no active version: exit code NOT_FOUND. */
final readonly class ReportNotInVcl
{
    public function __invoke(NotInVcl $missing): Outcome
    {
        return Outcome::failure($missing->what)->exitingWith(ExitCode::NOT_FOUND);
    }
}
