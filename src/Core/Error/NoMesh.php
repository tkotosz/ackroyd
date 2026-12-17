<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The workspace has no API Mesh. */
final readonly class NoMesh implements DomainError
{
    /** @param string $workspace the workspace, as it is named (`project Storefront API Mesh, workspace Stage`) */
    #[NoThrow]
    public function __construct(public string $workspace, public string $said = '')
    {
    }
}
