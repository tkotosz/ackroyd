<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The URL's host is none of the service's domains: purging it would be another service's cache, or none. */
final readonly class NotOnService implements DomainError
{
    /** @param list<string> $domains the active version's */
    #[NoThrow]
    public function __construct(public string $host, public string $service, public array $domains)
    {
    }
}
