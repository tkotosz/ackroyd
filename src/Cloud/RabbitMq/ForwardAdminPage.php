<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * A free local port forwarded to the admin page, port 15672 on that host (`ssh -L`), kept as a tunnel like the proxy.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class ForwardAdminPage
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(OpenRabbitMqInput $input): OpenRabbitMqInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
