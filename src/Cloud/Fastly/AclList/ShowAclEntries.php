<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/**
 * Its entries (IP or range, negated, comment) as a table.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class ShowAclEntries
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ListAclInput $input): Outcome|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
