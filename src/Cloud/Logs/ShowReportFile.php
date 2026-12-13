<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/**
 * The report, printed.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class ShowReportFile
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowReportInput $input): Outcome|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
