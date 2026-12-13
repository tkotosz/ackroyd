<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * Layer 1, the only real guarantee: a read-only database user when the environment has one,
 * looked for among the relationships, a replica (`database-slave`) first.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md). How a project gets such a user is an open
 * question of the plan.
 */
final readonly class FindReadOnlyUser
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(LimitedQuery $query): LimitedQuery|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
