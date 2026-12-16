<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:fastly:acl:list [<acl>] [--ip <address>] [-p <project>] [-e <environment>]` */
final readonly class ListAclInput
{
    #[NoThrow]
    public function __construct(
        #[Argument('The ACL\'s name (when not given: every ACL, with how many entries it has)')]
        public ?string $acl = null,
        #[Option('Only the entries holding this IPv4 or IPv6 address, in every ACL (or <acl>)')]
        public ?string $ip = null,
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
    ) {
    }
}
