<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** `--ip` checked before anything is asked: one IPv4 or IPv6 address, not a range. */
final readonly class CheckAclOptions
{
    #[NoThrow]
    public function __invoke(ListAclInput $input): AclRequest|BadAclOptions
    {
        if ($input->ip !== null && filter_var($input->ip, FILTER_VALIDATE_IP) === false) {
            return new BadAclOptions(['ip' => 'one IPv4 or IPv6 address, e.g. 192.0.2.7 or 2001:db8::7']);
        }

        return new AclRequest($input, new Target($input->project, $input->environment));
    }
}
