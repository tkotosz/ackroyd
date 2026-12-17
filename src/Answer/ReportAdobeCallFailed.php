<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\AdobeCallFailed;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/**
 * One of Adobe's APIs failed: what was asked and what it said, and what to do when it refused
 * the login, exit code ADOBE_FAILED.
 */
final readonly class ReportAdobeCallFailed
{
    public function __invoke(AdobeCallFailed $failed): Outcome
    {
        $lines = [$failed->status === 0
            ? "Adobe did not answer $failed->call."
            : "Adobe answered $failed->call with HTTP $failed->status."];
        if ($failed->said !== '') {
            $lines[] = $failed->said;
        }
        if ($failed->sentWith === AdobeCallFailed::PRESIGNED) {
            if ($failed->status === 403) {
                $lines[] = 'A log file\'s download link expires within minutes: run the command again.';
            }

            return Outcome::failure(...$lines)->exitingWith(ExitCode::ADOBE_FAILED);
        }
        if ($failed->sentWith === AdobeCallFailed::RUNTIME) {
            if ($failed->status === 401) {
                $lines[] = 'The workspace\'s Runtime login was refused. It is read from the Developer Console on '
                    . 'every run: if it was just changed, run the command again.';
            }

            return Outcome::failure(...$lines)->exitingWith(ExitCode::ADOBE_FAILED);
        }
        if ($failed->status === 401) {
            $lines[] = 'aio\'s login was refused: log in again with aio login --force.';
        }
        if ($failed->status === 403) {
            $lines[] = 'aio\'s login may not read it: is the user a developer of the organization, with access '
                . 'to the project?';
        }

        return Outcome::failure(...$lines)->exitingWith(ExitCode::ADOBE_FAILED);
    }
}
