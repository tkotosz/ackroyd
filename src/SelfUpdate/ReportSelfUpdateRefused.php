<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** Why the phar was not replaced, exit code UPDATE_FAILED; the phar running is as it was. */
final readonly class ReportSelfUpdateRefused
{
    public function __invoke(NotAPhar|DevelopmentBuild|UpdateFailed $refused): Outcome
    {
        $why = match (true) {
            $refused instanceof NotAPhar
                => 'self-update replaces the phar, and this runs from a checkout: update it with git instead.',
            $refused instanceof DevelopmentBuild
                => "This is a development build ($refused->version), not a release: --force replaces it with "
                . "$refused->latest.",
            $refused instanceof UpdateFailed => "Not updated: $refused->why.",
        };

        return Outcome::failure($why)->exitingWith(ExitCode::UPDATE_FAILED);
    }
}
