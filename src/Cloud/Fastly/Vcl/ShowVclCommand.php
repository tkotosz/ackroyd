<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:fastly:vcl`: the active version's generated VCL; `--snippets <folder>` writes each
 * snippet to its own file; `--diff <from>..<to>` uses Fastly's diff between versions. A skeleton:
 * its steps are named, none is ported yet.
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
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(FindActiveVersion::class)
            ->pipe(ShowVclOrSnippets::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(SomethingBroke::class);
    }
}
