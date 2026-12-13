<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * The activations matching the options (I/O Runtime's API).
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class FindActivations
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowActivationsInput $input): ShowActivationsInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
