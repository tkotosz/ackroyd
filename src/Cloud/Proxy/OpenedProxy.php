<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\Tunnel;
use Tkotosz\NoThrow\NoThrow;

/** The proxy: its tunnel, and whether it was already open. */
final readonly class OpenedProxy
{
    #[NoThrow]
    public function __construct(public Tunnel $tunnel, public bool $reused)
    {
    }
}
