<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Tkotosz\NoThrow\NoThrow;

/** The egress IP could not be found through the proxy: why. Said as a warning, not a failure. */
final readonly class EgressUnknown
{
    #[NoThrow]
    public function __construct(public string $url, public string $reason)
    {
    }
}
