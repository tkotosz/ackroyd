<?php

declare(strict_types=1);

namespace Ackroyd\Core\Sql\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** A quote, a quoted name or a comment opened and never closed. */
final readonly class UnfinishedStatement implements DomainError
{
    /** @param string $what what is not closed: `a string`, `a comment` */
    #[NoThrow]
    public function __construct(public string $what)
    {
    }
}
