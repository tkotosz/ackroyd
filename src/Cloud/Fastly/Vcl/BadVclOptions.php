<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** Options that don't go together, or a `--diff` that is not `<from>..<to>`. */
final readonly class BadVclOptions implements DomainError
{
    /** @param array<string, string> $problems the option, and what is wrong with it */
    #[NoThrow]
    public function __construct(public array $problems)
    {
    }
}
