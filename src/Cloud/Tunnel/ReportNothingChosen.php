<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/** Neither an id nor `--all` (or both): a usage error, exit code 2. */
final readonly class ReportNothingChosen
{
    #[NoThrow]
    public function __invoke(NothingChosen $nothing): Outcome
    {
        return Outcome::invalid(['id' => 'give a tunnel\'s id, or --all (not both)']);
    }
}
