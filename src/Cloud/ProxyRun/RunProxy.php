<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\ProxyRun;

use Ackroyd\Core\EgressUnknown;
use Ackroyd\Core\Tunnel;
use Tkotosz\NoThrow\NoThrow;

/** The run's proxy, and once checked, the IP its requests come from (or why that is not known). */
final readonly class RunProxy
{
    #[NoThrow]
    public function __construct(
        public RunThroughProxyInput $input,
        public Tunnel $tunnel,
        public string|EgressUnknown|null $egress = null,
    ) {
    }

    #[NoThrow]
    public function url(): string
    {
        return "socks5h://127.0.0.1:{$this->tunnel->localPort}";
    }
}
