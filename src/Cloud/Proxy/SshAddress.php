<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** An environment and the SSH address `magento-cloud` gave for it. */
final readonly class SshAddress
{
    #[NoThrow]
    public function __construct(public Target $target, public string $address)
    {
    }
}
