<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Ackroyd\Answer\ReportCloudCallFailed;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:deploys`: the environment's latest deploys (pushes, redeploys, merges, variable changes:
 * every activity that builds or deploys it), the latest first, with how each ended and how long it
 * took; `--failed` only the failed ones.
 */
#[Command(
    'cloud:deploys',
    'Lists the latest deploys of an environment: when, what, result, build and deploy time',
    tags: [Kind::Read],
)]
final readonly class ListDeploysCommand
{
    /** @return Pipeline<ListDeploysInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ListDeploysInput::class, 'cloud:deploys command')
            ->pipe(FindDeploys::class)
            ->pipe(ShowDeploys::class)
            ->pipeError(ReportBadDeployOptions::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
