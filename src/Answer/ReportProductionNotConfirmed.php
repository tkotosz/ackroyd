<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\ProductionNotConfirmed;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** Production not confirmed: nothing done, how to confirm it, exit code REFUSED. */
final readonly class ReportProductionNotConfirmed
{
    public function __invoke(ProductionNotConfirmed $refused): Outcome
    {
        return ($refused->refused
            ? Outcome::failure("Not confirmed: nothing was done on $refused->environment.")
            : Outcome::failure(
                "$refused->environment is a production environment: confirm it in a terminal, "
                . 'or add --allow-production.',
            ))->exitingWith(ExitCode::REFUSED);
    }
}
