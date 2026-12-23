<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** An option given wrongly: a limit, a number of lines, an id that is none. */
final readonly class BadDeployOptions implements DomainError
{
    /** @param array<string, string> $problems the option (or argument), and what is wrong with it */
    #[NoThrow]
    public function __construct(public array $problems)
    {
    }
}
