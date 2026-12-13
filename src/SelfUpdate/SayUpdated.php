<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/** From which version to which. */
final readonly class SayUpdated
{
    #[NoThrow]
    public function __invoke(Updated $updated): Outcome
    {
        return Outcome::success("Updated Ackroyd from $updated->from to $updated->to ($updated->path).");
    }
}
