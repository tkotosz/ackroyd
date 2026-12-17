<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Fastly\AclEntry;
use Tkotosz\NoThrow\NoThrow;

/** The ACLs found, and each one's entries (by its name), oldest first. */
final readonly class AclEntries
{
    /** @param array<string, list<AclEntry>> $entries */
    #[NoThrow]
    public function __construct(public FoundAcls $found, public array $entries)
    {
    }
}
