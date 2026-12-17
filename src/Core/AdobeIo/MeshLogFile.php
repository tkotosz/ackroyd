<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Tkotosz\NoThrow\NoThrow;

/** One file of a mesh's logs: its name, a presigned URL to download it (a secret of its own), its size. */
final readonly class MeshLogFile
{
    #[NoThrow]
    public function __construct(public string $key, public string $url, public int $size)
    {
    }
}
