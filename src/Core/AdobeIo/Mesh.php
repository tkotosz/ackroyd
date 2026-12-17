<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Tkotosz\NoThrow\NoThrow;

/** A workspace's API Mesh: the workspace, and the mesh's id. */
final readonly class Mesh
{
    #[NoThrow]
    public function __construct(public AdobeWorkspace $workspace, public string $id)
    {
    }

    /** `project Storefront API Mesh (AppBuilder), workspace Stage (mesh 0b1c…)` */
    #[NoThrow]
    public function label(): string
    {
        return "{$this->workspace->label()} (mesh $this->id)";
    }
}
