<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/**
 * `cloud:fastly:vcl [-p <project>] [-e <environment>] [--fastly-version <n>] [--sub <name>]
 * [--snippets <folder>] [--diff <from>..<to>]`
 */
final readonly class ShowVclInput
{
    #[NoThrow]
    public function __construct(
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option(
            'The Fastly service version (when not given: the active one), negative from the latest '
            . '(--fastly-version=-1); cloud:fastly:versions lists them',
        )]
        public ?int $fastlyVersion = null,
        #[Option('Print only this subroutine of the generated VCL (vcl_recv, vcl_hash, …)')]
        public ?string $sub = null,
        #[Option(
            'Write each snippet to its own file in this folder, instead of printing the VCL; files already '
            . 'there are overwritten or left as they are, so give an empty folder',
        )]
        public ?string $snippets = null,
        #[Option(
            'Print Fastly\'s diff between two versions instead: <from>..<to>, '
            . 'negative from the latest (--diff=-2..-1)',
        )]
        public ?string $diff = null,
    ) {
    }
}
