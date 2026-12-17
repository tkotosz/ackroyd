<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\NoRuntime;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** The workspace has no I/O Runtime namespace, exit code NOT_FOUND. */
final readonly class ReportNoRuntime
{
    public function __invoke(NoRuntime $none): Outcome
    {
        return Outcome::failure(
            "The $none->workspace has no I/O Runtime namespace.",
            'Only an App Builder workspace with Runtime enabled has activations.',
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
