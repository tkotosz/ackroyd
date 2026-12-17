<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Answer\ReportAdobeCallFailed;
use Ackroyd\Answer\ReportAdobeNotFound;
use Ackroyd\Answer\ReportAdobeNotNamed;
use Ackroyd\Answer\ReportAioFailed;
use Ackroyd\Answer\ReportNoRuntime;
use Ackroyd\Answer\ReportNotLoggedIn;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `appbuilder:logs`: a workspace's latest I/O Runtime activations (by action, in a time, the
 * failed ones only), as a table or as their log lines (`--logs`, `--grep`). Read with the
 * workspace's Runtime login, which the Developer Console gives `aio`'s login: held in memory
 * only. `aio`'s selection is never changed.
 */
#[Command(
    'appbuilder:logs',
    'Prints App Builder (I/O Runtime) activations: by action, time range, errors only, grep',
    tags: [Kind::Read],
)]
final readonly class ShowActivationsCommand
{
    /** @return Pipeline<ShowActivationsInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ShowActivationsInput::class, 'appbuilder:logs command')
            ->pipe(CheckActivationOptions::class)
            ->pipe(FindRuntime::class)
            ->pipe(FindAction::class)
            ->pipe(FindActivations::class)
            ->pipe(ReadActivations::class)
            ->pipe(ShowActivations::class)
            ->pipeError(ReportBadActivationOptions::class)
            ->pipeError(ReportNotLoggedIn::class)
            ->pipeError(ReportAioFailed::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportAdobeNotNamed::class)
            ->pipeError(ReportAdobeNotFound::class)
            ->pipeError(ReportNoRuntime::class)
            ->pipeError(ReportNoSuchAction::class)
            ->pipeError(ReportAdobeCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
