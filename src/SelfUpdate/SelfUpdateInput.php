<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `self-update [--force]` */
final readonly class SelfUpdateInput
{
    #[NoThrow]
    public function __construct(
        #[Option('Replace a development build too, or a version that is not older')]
        public bool $force = false,
    ) {
    }
}
