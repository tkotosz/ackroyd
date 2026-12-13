<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/**
 * The purge (Fastly's API), and what was purged said.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class Purge
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(PurgeFastlyInput $input): Outcome|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
