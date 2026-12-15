<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\ProxyRun;

use Ackroyd\Core\EgressIp;
use Tkotosz\NoThrow\NoThrow;

/** The address the command's requests will come from, asked through the proxy before it runs. */
final readonly class CheckEgress
{
    #[NoThrow]
    public function __construct(private EgressIp $egressIp)
    {
    }

    public function __invoke(RunProxy $proxy): RunProxy
    {
        return new RunProxy($proxy->input, $proxy->tunnel, $this->egressIp->through($proxy->tunnel->localPort));
    }
}
