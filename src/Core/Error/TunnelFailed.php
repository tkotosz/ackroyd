<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** `ssh` could not open (or close) a tunnel: what it said. */
final readonly class TunnelFailed implements DomainError
{
    #[NoThrow]
    public function __construct(public string $what, public int $exitCode, public string $said)
    {
    }
}
