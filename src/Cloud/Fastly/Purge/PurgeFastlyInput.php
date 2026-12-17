<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/**
 * `cloud:fastly:purge (--url <url> | --key <key> | --all) [-p <project>] [-e <environment>]
 * [--soft] [--allow-production]`
 */
final readonly class PurgeFastlyInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('One URL (http or https, on one of the service\'s domains): what is cached for it')]
        public ?string $url = null,
        #[Option('One surrogate key: everything cached with it (how Adobe Commerce purges)')]
        public ?string $key = null,
        #[Option('Everything: every request goes to the origin until the cache fills again')]
        public bool $all = false,
        #[Option('Mark it stale instead of removing it, as the Magento admin purges (not with --all)')]
        public bool $soft = false,
        #[Option('Go on on a production environment without asking (for scripts and agents)')]
        public bool $allowProduction = false,
    ) {
    }
}
