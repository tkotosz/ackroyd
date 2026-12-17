<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\AdobeNotFound;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/**
 * No organization, project or workspace is the one named, or several are: the ones there are (or
 * that it matched), exit code NOT_FOUND.
 */
final readonly class ReportAdobeNotFound
{
    public function __invoke(AdobeNotFound $notFound): Outcome
    {
        $in = $notFound->where === '' ? '' : " in $notFound->where";

        return $notFound->several
            ? Outcome::failure(
                "\"$notFound->asked\" matches several of the {$notFound->kind}s$in: "
                . implode(', ', $notFound->names) . '.',
                'Name one of them (by its name, title or id).',
            )->exitingWith(ExitCode::NOT_FOUND)
            : Outcome::failure(
                "No $notFound->kind \"$notFound->asked\"$in.",
                $notFound->names === []
                    ? "There is none that aio's login can see."
                    : 'There are: ' . implode(', ', $notFound->names) . '.',
            )->exitingWith(ExitCode::NOT_FOUND);
    }
}
