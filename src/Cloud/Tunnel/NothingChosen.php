<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** Neither a tunnel's id nor `--all`, or both: which tunnels to close is not clear. */
final readonly class NothingChosen implements DomainError
{
    #[NoThrow]
    public function __construct()
    {
    }
}
