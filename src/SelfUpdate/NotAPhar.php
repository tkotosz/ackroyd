<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** Running from a checkout, not a phar: there is no phar to replace. */
final readonly class NotAPhar implements DomainError
{
    #[NoThrow]
    public function __construct()
    {
    }
}
