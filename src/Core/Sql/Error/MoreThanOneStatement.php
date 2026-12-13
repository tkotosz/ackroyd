<?php

declare(strict_types=1);

namespace Ackroyd\Core\Sql\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** A `;` outside quotes and comments with more after it: only one statement is run. */
final readonly class MoreThanOneStatement implements DomainError
{
    #[NoThrow]
    public function __construct(public int $count)
    {
    }
}
