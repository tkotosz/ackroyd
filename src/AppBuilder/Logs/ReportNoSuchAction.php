<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** No such action, or several: the actions there are (or those it matched), exit code NOT_FOUND. */
final readonly class ReportNoSuchAction
{
    public function __invoke(NoSuchAction $none): Outcome
    {
        return ($none->several
            ? Outcome::failure(
                "\"$none->asked\" matches several actions of the $none->namespace: "
                . implode(', ', $none->actions) . '.',
                'Name one of them (its name, or package/action).',
            )
            : Outcome::failure(
                "No action \"$none->asked\" in the $none->namespace.",
                $none->actions === [] ? 'It has no actions.' : 'Its actions: ' . implode(', ', $none->actions) . '.',
            ))->exitingWith(ExitCode::NOT_FOUND);
    }
}
