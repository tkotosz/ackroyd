<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The environment has no Fastly credentials: not one with Fastly (an integration environment). */
final readonly class NoFastly implements DomainError
{
    #[NoThrow]
    public function __construct(public Target $target)
    {
    }
}
