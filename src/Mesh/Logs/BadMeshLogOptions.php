<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** An option given wrongly: a time that is none, or a time the logs don't reach. */
final readonly class BadMeshLogOptions implements DomainError
{
    /** @param array<string, string> $problems the option, and what is wrong with it */
    #[NoThrow]
    public function __construct(public array $problems)
    {
    }
}
