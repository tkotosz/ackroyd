<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `appbuilder:logs`: I/O Runtime activations by action, time range, errors only, grep. Logs are
 * kept for about three days; older ones need log forwarding. A skeleton: its steps are named, none
 * is ported yet.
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
            ->pipe(UseAioLogin::class)
            ->pipe(FindActivations::class)
            ->pipe(ShowActivationLogs::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(SomethingBroke::class);
    }
}
