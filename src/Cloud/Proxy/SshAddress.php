<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Tkotosz\NoThrow\NoThrow;

/** The proxy asked for, and the SSH address `magento-cloud` gave for its environment. */
final readonly class SshAddress
{
    #[NoThrow]
    public function __construct(public ProxyRequest $request, public string $address)
    {
    }
}
