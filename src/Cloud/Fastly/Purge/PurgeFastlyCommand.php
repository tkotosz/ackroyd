<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:fastly:purge`: one URL, one surrogate key, or everything (`--all`, with the production
 * step). A skeleton: its steps are named, none is ported yet.
 */
#[Command(
    'cloud:fastly:purge',
    'Purges one URL, one surrogate key, or everything (--all) from Fastly',
    tags: [Kind::Write],
)]
final readonly class PurgeFastlyCommand
{
    /** @return Pipeline<PurgeFastlyInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(PurgeFastlyInput::class, 'cloud:fastly:purge command')
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(CheckProduction::class)
            ->pipe(Purge::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(SomethingBroke::class);
    }
}
