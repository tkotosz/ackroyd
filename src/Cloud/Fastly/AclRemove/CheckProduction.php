<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * On a production environment: asked to confirm in a
 * terminal; without one, refused unless `--allow-production` was given.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class CheckProduction
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(RemoveAclEntryInput $input): RemoveAclEntryInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
