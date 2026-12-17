<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Tkotosz\NoThrow\NoThrow;

/** A workspace of the Developer Console, with its project and organization. */
final readonly class AdobeWorkspace
{
    #[NoThrow]
    public function __construct(public ConsoleItem $org, public ConsoleItem $project, public ConsoleItem $workspace)
    {
    }

    /** `project Storefront API Mesh (AppBuilder), workspace Stage` */
    #[NoThrow]
    public function label(): string
    {
        return "project {$this->project->label()}, workspace {$this->workspace->label()}";
    }
}
