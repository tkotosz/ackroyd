<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Ackroyd\Core\Fastly\IpRange;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** The command line, checked: the ACL, the address or range, and the environment. */
final readonly class EntryAsked
{
    #[NoThrow]
    public function __construct(public RemoveAclEntryInput $input, public Target $target, public IpRange $range)
    {
    }
}
