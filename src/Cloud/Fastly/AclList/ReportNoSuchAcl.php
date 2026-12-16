<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** No such ACL, or no active version: exit code NOT_FOUND. */
final readonly class ReportNoSuchAcl
{
    public function __invoke(NoSuchAcl $missing): Outcome
    {
        return Outcome::failure($missing->what)->exitingWith(ExitCode::NOT_FOUND);
    }
}
