<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Tkotosz\NoThrow\NoThrow;

/** A mesh, and the login to read its logs with (in memory only). */
final readonly class MeshAccessed
{
    #[NoThrow]
    public function __construct(public AdobeLogin $login, public Mesh $mesh)
    {
    }
}
