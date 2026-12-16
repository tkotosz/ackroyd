<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Turnout\Console\Outcome;

/** An `--ip` that is not an IP address: used wrongly, exit code 2. */
final readonly class ReportBadAclOptions
{
    public function __invoke(BadAclOptions $bad): Outcome
    {
        return Outcome::invalid($bad->problems);
    }
}
