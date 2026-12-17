<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\AdobeNotNamed;
use Turnout\Console\Outcome;

/** No organization, project or workspace was named: how to name one, and the ones there are, exit code 2. */
final readonly class ReportAdobeNotNamed
{
    public function __invoke(AdobeNotNamed $notNamed): Outcome
    {
        $how = $notNamed->setting === null ? $notNamed->option : "$notNamed->option or $notNamed->setting";

        return Outcome::invalid([
            $notNamed->kind => "name one with $how (aio has none selected"
                . ($notNamed->kind === 'organization' ? '' : ' there') . ')'
                . ($notNamed->names === [] ? '' : ': ' . implode(', ', $notNamed->names)),
        ]);
    }
}
