<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/** `self-update`: the phar replaced with the latest release from GitHub, checked before it replaces anything. */
#[Command('self-update', 'Replaces this phar with the latest release', tags: [Kind::Write])]
final readonly class SelfUpdateCommand
{
    /** @return Pipeline<SelfUpdateInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(SelfUpdateInput::class, 'self-update command')
            ->pipe(FindThisPhar::class)
            ->pipe(FindLatestRelease::class)
            ->pipe(CheckNewer::class)
            ->pipe(Download::class)
            ->pipe(Verify::class)
            ->pipe(Replace::class)
            ->pipe(SayUpdated::class)
            ->pipeError(SayAlreadyLatest::class)
            ->pipeError(ReportSelfUpdateRefused::class)
            ->pipeError(SomethingBroke::class);
    }
}
