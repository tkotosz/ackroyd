<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclAdd;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:fastly:acl:add <acl> <ip> [--comment <text>] [-p <project>] [-e <environment>] [--allow-production]` */
final readonly class AddAclEntryInput
{
    #[NoThrow]
    public function __construct(
        #[Argument('The ACL\'s name (cloud:fastly:acl:list shows them)')]
        public string $acl,
        #[Argument('The IP address or range (CIDR): 192.0.2.7, 192.0.2.0/24, 2001:db8::/32')]
        public string $ip,
        #[Option('Why it is added, and by whom: kept with the entry')]
        public string $comment = '',
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('Go on on a production environment without asking (for scripts and agents)')]
        public bool $allowProduction = false,
    ) {
    }
}
