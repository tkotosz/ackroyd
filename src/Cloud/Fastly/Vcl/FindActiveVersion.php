<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * The service's active version (Fastly's API).
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class FindActiveVersion
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowVclInput $input): ShowVclInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
