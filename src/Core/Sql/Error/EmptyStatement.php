<?php

declare(strict_types=1);

namespace Ackroyd\Core\Sql\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** Nothing to run: the statement is empty, or only comments. */
final readonly class EmptyStatement implements DomainError
{
    #[NoThrow]
    public function __construct()
    {
    }
}
