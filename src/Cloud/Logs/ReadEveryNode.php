<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * Each node read at once over SSH, filtered there (`--grep`, `--since`, `--level`), so only matching lines travel.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class ReadEveryNode
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowLogsInput $input): ShowLogsInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
