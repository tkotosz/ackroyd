<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/**
 * Layer 2: the statement run in a read-only transaction over SSH (`SET SESSION TRANSACTION READ
 * ONLY; START TRANSACTION READ ONLY; <statement>; ROLLBACK;`), its rows given as a table.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class RunReadOnly
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(LimitedQuery $query): Outcome|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
