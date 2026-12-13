<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;

/** The phar this runs from, and its version: from a checkout there is none. */
final readonly class FindThisPhar
{
    #[NoThrow]
    public function __construct(private ThisPhar $phar)
    {
    }

    #[NoThrow]
    public function __invoke(SelfUpdateInput $input): UpdateRequest|NotAPhar
    {
        return $this->phar->path === null
            ? new NotAPhar()
            : new UpdateRequest($this->phar->path, $this->phar->version, $input->force);
    }
}
