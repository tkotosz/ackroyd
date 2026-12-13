<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * The RabbitMQ relationship's host and login (`magento-cloud environment:relationships`).
 *
 * Not ported yet: gives NotPortedYet (PORTING.md).
 */
final readonly class FindRabbitMq
{
    // @phpstan-ignore return.unusedType (the type it gives once ported; until then only NotPortedYet)
    #[NoThrow]
    public function __invoke(OpenRabbitMqInput $input): OpenRabbitMqInput|NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
