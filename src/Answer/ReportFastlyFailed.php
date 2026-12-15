<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** Fastly's API failed: what was asked and what it said, exit code FASTLY_FAILED. */
final readonly class ReportFastlyFailed
{
    public function __invoke(FastlyFailed $failed): Outcome
    {
        $lines = [$failed->status === 0
            ? "Fastly did not answer $failed->call."
            : "Fastly answered $failed->call with HTTP $failed->status."];
        if ($failed->said !== '') {
            $lines[] = $failed->said;
        }

        return Outcome::failure(...$lines)->exitingWith(ExitCode::FASTLY_FAILED);
    }
}
