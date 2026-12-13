<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * The login of Adobe's `aio` command line, reused (how is an open question of the plan).
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class UseAioLogin
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(ShowActivationsInput $input): ShowActivationsInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
