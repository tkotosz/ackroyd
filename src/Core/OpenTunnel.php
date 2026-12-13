<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Tkotosz\NoThrow\NoThrow;

/** A tunnel Ackroyd started, and whether its SSH connection is still up. */
final readonly class OpenTunnel
{
    #[NoThrow]
    public function __construct(public Tunnel $tunnel, public bool $alive)
    {
    }
}
