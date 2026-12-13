<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/**
 * The URL and the login; with `--browser`, the page opened.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class ShowAdminPage
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(OpenRabbitMqInput $input): Outcome|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
