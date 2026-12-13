<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * FASTLY_SERVICE_ID and FASTLY_API_TOKEN read over SSH (`printenv`), kept in memory for this run
 * only: never written or printed.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class ReadFastlyCredentials
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowVclInput $input): ShowVclInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
