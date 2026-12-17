<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** No such entry: nothing removed, how to find the entries holding an address, exit code NOT_FOUND. */
final readonly class ReportNoSuchEntry
{
    public function __invoke(NoSuchEntry $none): Outcome
    {
        $address = explode('/', $none->range)[0];

        return Outcome::failure(
            "ACL $none->acl on version $none->version (active) has no entry $none->range: nothing was removed.",
            'Only an entry of exactly that address or range is removed. The entries holding an address: '
            . "cloud:fastly:acl:list $none->acl --ip $address",
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
