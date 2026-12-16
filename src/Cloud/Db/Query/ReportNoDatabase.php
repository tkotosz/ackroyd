<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** No database relationship on the environment: the ones it has, exit code NOT_FOUND. */
final readonly class ReportNoDatabase
{
    public function __invoke(NoDatabase $missing): Outcome
    {
        $has = $missing->relationships === [] ? 'none' : implode(', ', $missing->relationships);

        return Outcome::failure(
            'The environment has no database relationship (' . implode(' or ', QueryScript::RELATIONSHIPS)
            . "); its relationships: $has.",
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
