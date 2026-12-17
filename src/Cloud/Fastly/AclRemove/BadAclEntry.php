<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The address or range is none. */
final readonly class BadAclEntry implements DomainError
{
    /** @param array<string, string> $problems the argument, and what is wrong with it */
    #[NoThrow]
    public function __construct(public array $problems)
    {
    }
}
