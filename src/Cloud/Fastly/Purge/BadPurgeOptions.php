<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** Not one of --url, --key and --all, or a URL that is none. */
final readonly class BadPurgeOptions implements DomainError
{
    /** @param array<string, string> $problems the option, and what is wrong with it */
    #[NoThrow]
    public function __construct(public array $problems)
    {
    }
}
