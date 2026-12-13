<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/** `--rows` or `--seconds` below 1: a usage error, exit code 2. */
final readonly class ReportBadLimit
{
    #[NoThrow]
    public function __invoke(BadLimit $bad): Outcome
    {
        return Outcome::invalid([$bad->option => 'at least 1']);
    }
}
