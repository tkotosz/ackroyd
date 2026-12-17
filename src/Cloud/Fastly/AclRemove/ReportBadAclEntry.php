<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Turnout\Console\Outcome;

/** Used wrongly: exit code 2. */
final readonly class ReportBadAclEntry
{
    public function __invoke(BadAclEntry $bad): Outcome
    {
        return Outcome::invalid($bad->problems);
    }
}
