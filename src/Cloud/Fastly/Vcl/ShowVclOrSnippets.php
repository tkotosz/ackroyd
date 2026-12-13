<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/**
 * The generated VCL; or each snippet written to its file; or the diff.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class ShowVclOrSnippets
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowVclInput $input): Outcome|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
