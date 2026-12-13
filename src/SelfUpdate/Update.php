<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;

/** The phar running, and the release that would replace it. */
final readonly class Update
{
    #[NoThrow]
    public function __construct(public UpdateRequest $request, public Release $release)
    {
    }
}
