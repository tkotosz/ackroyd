<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * The files of that log on a node: the current one, and the rotated and .gz ones `--since` reaches
 * (Pro and Starter paths differ: see the plan's open questions).
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class FindLogFiles
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowLogsInput $input): ShowLogsInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
