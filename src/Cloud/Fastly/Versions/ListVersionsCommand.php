<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Versions;

use Ackroyd\Answer\ReportCloudCallFailed;
use Ackroyd\Answer\ReportFastlyFailed;
use Ackroyd\Answer\ReportNoFastly;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:fastly:versions`: the environment's Fastly service versions, newest first (which is
 * active, which locked, when, the comment), for `cloud:fastly:vcl --fastly-version` and `--diff`.
 */
#[Command(
    'cloud:fastly:versions',
    'Lists the Fastly service\'s latest versions: active, locked, updated, comment',
    tags: [Kind::Read],
)]
final readonly class ListVersionsCommand
{
    /** @return Pipeline<ListVersionsInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ListVersionsInput::class, 'cloud:fastly:versions command')
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(ShowVersions::class)
            ->pipeError(ReportNoFastly::class)
            ->pipeError(ReportFastlyFailed::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
