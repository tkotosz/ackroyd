<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The latest release is not newer than the phar running: nothing to do. */
final readonly class AlreadyLatest implements DomainError
{
    #[NoThrow]
    public function __construct(public string $version, public string $latest)
    {
    }
}
