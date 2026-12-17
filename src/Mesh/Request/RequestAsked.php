<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Request;

use Ackroyd\Core\AdobeIo\MeshAccessed;
use Tkotosz\NoThrow\NoThrow;

/** The RayID asked for, and the mesh to ask. */
final readonly class RequestAsked
{
    #[NoThrow]
    public function __construct(public string $ray, public MeshAccessed $accessed)
    {
    }
}
