<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** `magento-cloud` or `ssh` is not there: which, and how to name another, exit code TOOL_MISSING. */
final readonly class ReportToolMissing
{
    public function __invoke(ToolMissing $missing): Outcome
    {
        return Outcome::failure(
            "Can't run $missing->tool ($missing->binary): install it, put it on the PATH, "
            . "or name it with $missing->setting.",
        )->exitingWith(ExitCode::TOOL_MISSING);
    }
}
