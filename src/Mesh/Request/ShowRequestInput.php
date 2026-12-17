<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Request;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `mesh:logs:request <ray> [--org <org>] [--project <project>] [-w <workspace>]` */
final readonly class ShowRequestInput
{
    #[NoThrow]
    public function __construct(
        #[Argument('The request\'s RayID (mesh:logs:recent lists them; the CF-Ray header\'s first part)')]
        public string $ray,
        #[Option('The organization: its name or id (when not given: ACKROYD_ADOBE_ORG, else aio\'s)')]
        public ?string $org = null,
        #[Option(
            'The project holding the mesh: its name, title or id (when not given: ACKROYD_ADOBE_PROJECT, '
            . 'else aio\'s)',
        )]
        public ?string $project = null,
        #[Option('The workspace: its name or id, e.g. production, stage (when not given: aio\'s)', shortcut: 'w')]
        public ?string $workspace = null,
    ) {
    }
}
