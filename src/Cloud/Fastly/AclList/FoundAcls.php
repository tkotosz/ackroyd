<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Fastly\Acl;
use Tkotosz\NoThrow\NoThrow;

/** The ACLs to read, by name: every ACL of the active version, or the one named. */
final readonly class FoundAcls
{
    /** @param list<Acl> $acls */
    #[NoThrow]
    public function __construct(public AclService $service, public int $version, public array $acls)
    {
    }
}
