<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The ACL holds no entry of exactly that address or range. */
final readonly class NoSuchEntry implements DomainError
{
    #[NoThrow]
    public function __construct(public string $range, public string $acl, public int $version)
    {
    }
}
