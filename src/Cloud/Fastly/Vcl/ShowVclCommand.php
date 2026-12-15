<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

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
 * `cloud:fastly:vcl`: the generated VCL of the active version (or `--fastly-version`), or one
 * subroutine of it (`--sub`); `--snippets <folder>` writes each snippet to its own file;
 * `--diff <from>..<to>` prints Fastly's diff between versions. The credentials are read on the
 * environment, held in memory for the run.
 */
#[Command(
    'cloud:fastly:vcl',
    'Prints the active Fastly version\'s generated VCL, its snippets, or a diff between versions',
    tags: [Kind::Read],
)]
final readonly class ShowVclCommand
{
    /** @return Pipeline<ShowVclInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ShowVclInput::class, 'cloud:fastly:vcl command')
            ->pipe(CheckOptions::class)
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(FindVersion::class)
            ->pipe(ShowVclOrSnippets::class)
            ->pipeError(ReportBadVclOptions::class)
            ->pipeError(ReportNoFastly::class)
            ->pipeError(ReportFastlyFailed::class)
            ->pipeError(ReportNotInVcl::class)
            ->pipeError(ReportSnippetsNotWritten::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
