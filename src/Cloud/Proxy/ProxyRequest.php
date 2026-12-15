<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** The proxy asked for: through which environment (and instance), on which local port if one was given. */
final readonly class ProxyRequest
{
    #[NoThrow]
    public function __construct(public Target $target, public ?int $port)
    {
    }
}
