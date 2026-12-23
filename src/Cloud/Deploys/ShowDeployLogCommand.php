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
 * `cloud:deploys:log [<id>]`: one deploy's log (the environment's latest deploy when no id is
 * given), its last lines, with what the deploy was: how it ended, when, and its commits.
 */
#[Command(
    'cloud:deploys:log',
    'Prints a deploy\'s log (the latest deploy\'s when no id is given) with its result, time and commits',
    tags: [Kind::Read],
)]
final readonly class ShowDeployLogCommand
{
    /** @return Pipeline<ShowDeployLogInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ShowDeployLogInput::class, 'cloud:deploys:log command')
            ->pipe(FindDeployLog::class)
            ->pipe(ShowDeployLog::class)
            ->pipeError(ReportBadDeployOptions::class)
            ->pipeError(ReportNoSuchDeploy::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
