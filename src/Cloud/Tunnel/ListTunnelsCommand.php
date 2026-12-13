<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\NoInput;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/** `cloud:tunnel:list`: the tunnels this tool started, whether each is still up. */
#[Command(
    'cloud:tunnel:list',
    'Lists the tunnels Ackroyd started: kind, environment, local port, alive or not',
    tags: [Kind::Read],
)]
final readonly class ListTunnelsCommand
{
    /** @return Pipeline<NoInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(NoInput::class, 'List the tunnels command')
            ->pipe(ReadTunnels::class)
            ->pipe(ShowTunnels::class)
            ->pipeError(SomethingBroke::class);
    }
}
