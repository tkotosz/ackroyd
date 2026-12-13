<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;

/** The phar replaced: from which version to which. */
final readonly class Updated
{
    #[NoThrow]
    public function __construct(public string $path, public string $from, public string $to)
    {
    }
}
