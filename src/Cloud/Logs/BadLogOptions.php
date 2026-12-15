<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** An option given wrongly: a log name that is no name or path, a time, a level, a count. */
final readonly class BadLogOptions implements DomainError
{
    /** @param array<string, string> $problems the option (or argument), and what is wrong with it */
    #[NoThrow]
    public function __construct(public array $problems)
    {
    }
}
