<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;

/** The release's phar, downloaded beside the one running (same file system, so it can be renamed over it). */
final readonly class Downloaded
{
    #[NoThrow]
    public function __construct(public Update $update, public string $file)
    {
    }
}
