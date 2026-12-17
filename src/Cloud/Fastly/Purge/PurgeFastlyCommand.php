<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Ackroyd\Answer\ReportCloudCallFailed;
use Ackroyd\Answer\ReportFastlyFailed;
use Ackroyd\Answer\ReportNoFastly;
use Ackroyd\Answer\ReportProductionNotConfirmed;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:fastly:purge`: one URL, one surrogate key, or everything (`--all`) purged from the
 * environment's Fastly service. A production environment is confirmed first (or
 * `--allow-production`); the credentials are read on the environment, held in memory for the run.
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
            ->pipe(CheckPurgeOptions::class)
            ->pipe(CheckProduction::class)
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(Purge::class)
            ->pipeError(ReportBadPurgeOptions::class)
            ->pipeError(ReportProductionNotConfirmed::class)
            ->pipeError(ReportNoFastly::class)
            ->pipeError(ReportNotOnService::class)
            ->pipeError(ReportUrlPurgeRefused::class)
            ->pipeError(ReportFastlyFailed::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
