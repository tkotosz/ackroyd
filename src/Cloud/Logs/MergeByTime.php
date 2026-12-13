<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/**
 * The lines merged by their time, each prefixed with its node; with `--follow`, each new line yielded
 * as a report until Ctrl+C.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class MergeByTime
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowLogsInput $input): Outcome|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
