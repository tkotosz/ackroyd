<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The ACL named is not on the active version, or the service has no active version. */
final readonly class NoSuchAcl implements DomainError
{
    #[NoThrow]
    public function __construct(public string $what)
    {
    }
}
