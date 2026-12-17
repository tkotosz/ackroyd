<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\AioFailed;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** `aio` failed: what was asked and what it said, exit code ADOBE_FAILED. */
final readonly class ReportAioFailed
{
    public function __invoke(AioFailed $failed): Outcome
    {
        $lines = [$failed->exitCode > 0
            ? "aio $failed->call failed (exit code $failed->exitCode)."
            : "aio $failed->call failed."];
        if ($failed->said !== '') {
            $lines[] = $failed->said;
        }

        return Outcome::failure(...$lines)->exitingWith(ExitCode::ADOBE_FAILED);
    }
}
