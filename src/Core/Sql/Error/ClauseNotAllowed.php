<?php

declare(strict_types=1);

namespace Ackroyd\Core\Sql\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** A part a read may not have: `INTO OUTFILE`, `FOR UPDATE`, `GET_LOCK(…)`, … */
final readonly class ClauseNotAllowed implements DomainError
{
    /** @param string $clause the part, as the rule names it (`INTO OUTFILE`) */
    #[NoThrow]
    public function __construct(public string $clause)
    {
    }
}
