<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\EgressUnknown;
use Tkotosz\NoThrow\NoThrow;

/** The proxy, and the IP the world sees its requests come from (or why that is not known). */
final readonly class ProxyEgress
{
    #[NoThrow]
    public function __construct(public OpenedProxy $proxy, public string|EgressUnknown $egress)
    {
    }
}
