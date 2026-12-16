<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** An `--ip` that is not an IP address. */
final readonly class BadAclOptions implements DomainError
{
    /** @param array<string, string> $problems the option, and what is wrong with it */
    #[NoThrow]
    public function __construct(public array $problems)
    {
    }
}
