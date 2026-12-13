<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/**
 * Their logs, newest last.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class ShowActivationLogs
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowActivationsInput $input): Outcome|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
