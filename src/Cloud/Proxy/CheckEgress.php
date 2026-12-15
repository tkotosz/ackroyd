<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\EgressIp;
use Ackroyd\Core\EgressUnknown;
use Tkotosz\NoThrow\NoThrow;

/** The address requests through the proxy come from, asked through it: proof that it works. */
final readonly class CheckEgress
{
    #[NoThrow]
    public function __construct(private EgressIp $egressIp)
    {
    }

    public function __invoke(OpenedProxy $proxy): ProxyEgress
    {
        return new ProxyEgress($proxy, $this->egressIp->through($proxy->tunnel->localPort));
    }
}
