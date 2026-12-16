<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Tkotosz\NoThrow\NoThrow;

/** An ACL of the active version: its id (its entries are read by it) and its name. */
final readonly class Acl
{
    #[NoThrow]
    public function __construct(public string $id, public string $name)
    {
    }
}
