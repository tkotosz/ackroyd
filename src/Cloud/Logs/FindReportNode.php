<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * The node holding `var/report/<id>` (every node asked at once).
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class FindReportNode
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowReportInput $input): ShowReportInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
