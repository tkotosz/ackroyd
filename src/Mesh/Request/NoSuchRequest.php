<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Request;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The API has no log of the request: not a recent one, or not sampled. */
final readonly class NoSuchRequest implements DomainError
{
    #[NoThrow]
    public function __construct(public string $ray, public string $mesh)
    {
    }
}
