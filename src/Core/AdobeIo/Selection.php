<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Tkotosz\NoThrow\NoThrow;

/** `aio`'s selected organization, project and workspace (`aio where`), by id; each may be missing. */
final readonly class Selection
{
    #[NoThrow]
    public function __construct(
        public ?string $org = null,
        public ?string $project = null,
        public ?string $workspace = null,
    ) {
    }
}
