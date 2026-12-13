<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\ExitCode;
use Ackroyd\Core\NotPortedYet;
use Turnout\Console\Outcome;

/** A step of the skeleton that is not ported yet: said, with its name, exit code NOT_PORTED. */
final readonly class ReportNotPorted
{
    public function __invoke(NotPortedYet $notPorted): Outcome
    {
        return Outcome::failure(
            "Not ported yet: this command's step {$notPorted->stepName()} does nothing so far.",
            'PORTING.md says how a command is ported; COMMANDS.md lists where each one is.',
        )->exitingWith(ExitCode::NOT_PORTED);
    }
}
