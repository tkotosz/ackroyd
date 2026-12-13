<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;

/** The phar to replace, its version, and whether `--force` was given. */
final readonly class UpdateRequest
{
    #[NoThrow]
    public function __construct(public string $path, public string $version, public bool $force)
    {
    }
}
