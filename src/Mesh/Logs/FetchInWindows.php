<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * The logs fetched in windows of 30 minutes at most.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class FetchInWindows
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowMeshLogsInput $input): ShowMeshLogsInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
