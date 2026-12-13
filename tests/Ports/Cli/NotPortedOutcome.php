<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** What a command answers when one of its steps is not ported yet. */
final class NotPortedOutcome
{
    public static function of(string $step): Outcome
    {
        return Outcome::failure(
            "Not ported yet: this command's step $step does nothing so far.",
            'PORTING.md says how a command is ported; COMMANDS.md lists where each one is.',
        )->exitingWith(ExitCode::NOT_PORTED);
    }
}
