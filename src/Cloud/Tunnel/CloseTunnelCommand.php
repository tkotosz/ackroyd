<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Ackroyd\Answer\ReportTunnelFailed;
use Ackroyd\Answer\ReportTunnelNotFound;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/** `cloud:tunnel:close <id>|--all`: ends a tunnel this tool started (`ssh -O exit`), or all of them. */
#[Command('cloud:tunnel:close', 'Closes one tunnel Ackroyd started, or all of them', tags: [Kind::Tunnel])]
final readonly class CloseTunnelCommand
{
    /** @return Pipeline<CloseTunnelInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(CloseTunnelInput::class, 'Close a tunnel command')
            ->pipe(ChooseTunnels::class)
            ->pipe(CloseTunnels::class)
            ->pipe(SayClosed::class)
            ->pipeError(ReportNothingChosen::class)
            ->pipeError(ReportTunnelNotFound::class)
            ->pipeError(ReportTunnelFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
