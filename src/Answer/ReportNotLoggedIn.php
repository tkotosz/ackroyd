<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\NotLoggedIn;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** `aio` has no login Ackroyd can use: why, and how to log in, exit code ADOBE_FAILED. */
final readonly class ReportNotLoggedIn
{
    public function __invoke(NotLoggedIn $notLoggedIn): Outcome
    {
        return Outcome::failure(
            rtrim($notLoggedIn->why, '.') . '.',
            'Log in with aio login (Ackroyd uses aio\'s login and never logs in itself).',
        )->exitingWith(ExitCode::ADOBE_FAILED);
    }
}
