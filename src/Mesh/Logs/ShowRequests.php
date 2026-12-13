<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/**
 * The requests as a table, or one request in full.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class ShowRequests
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowMeshLogsInput $input): Outcome|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
