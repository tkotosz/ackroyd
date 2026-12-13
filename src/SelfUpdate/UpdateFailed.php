<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The update could not be done: why. The phar running is left as it was. */
final readonly class UpdateFailed implements DomainError
{
    #[NoThrow]
    public function __construct(public string $why)
    {
    }
}
