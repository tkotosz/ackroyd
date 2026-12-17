<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** An option given wrongly: a time that is none, a pattern that doesn't compile, a limit out of range. */
final readonly class BadActivationOptions implements DomainError
{
    /** @param array<string, string> $problems the option, and what is wrong with it */
    #[NoThrow]
    public function __construct(public array $problems)
    {
    }
}
