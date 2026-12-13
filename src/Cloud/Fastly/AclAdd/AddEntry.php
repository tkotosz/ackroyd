<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclAdd;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/**
 * The entry added (Fastly's API), and a warning when the VCL doesn't check that ACL.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class AddEntry
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(AddAclEntryInput $input): Outcome|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
