<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/** Nothing newer: a success, nothing changed. */
final readonly class SayAlreadyLatest
{
    #[NoThrow]
    public function __invoke(AlreadyLatest $latest): Outcome
    {
        return Outcome::success("Ackroyd $latest->version is the latest (the latest release is $latest->latest).");
    }
}
