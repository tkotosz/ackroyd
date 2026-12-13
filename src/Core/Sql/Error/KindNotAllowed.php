<?php

declare(strict_types=1);

namespace Ackroyd\Core\Sql\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** Not a statement that only reads: only SELECT, SHOW, DESCRIBE, EXPLAIN and WITH … SELECT run. */
final readonly class KindNotAllowed implements DomainError
{
    /** @param string $kind what it starts with (`UPDATE`), or what a WITH leads to */
    #[NoThrow]
    public function __construct(public string $kind)
    {
    }
}
