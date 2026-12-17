<?php

declare(strict_types=1);

namespace Ackroyd\Core\Fastly;

use Tkotosz\NoThrow\NoThrow;

/** The active version's number, and its ACLs (by name), or the one named. */
final readonly class ActiveAcls
{
    /** @param list<Acl> $acls */
    #[NoThrow]
    public function __construct(public int $version, public array $acls)
    {
    }
}
