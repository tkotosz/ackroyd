<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Ackroyd\Core\Fastly\IpRange;
use Ackroyd\Core\Target;

/** The address or range checked before anything is asked. */
final readonly class CheckEntry
{
    public const string RANGE = 'an IPv4 or IPv6 address or range, e.g. 192.0.2.7, 192.0.2.0/24 or 2001:db8::/32';

    public function __invoke(RemoveAclEntryInput $input): EntryAsked|BadAclEntry
    {
        $range = IpRange::parse($input->ip);

        return $range === null
            ? new BadAclEntry(['ip' => self::RANGE])
            : new EntryAsked($input, new Target($input->project, $input->environment), $range);
    }
}
