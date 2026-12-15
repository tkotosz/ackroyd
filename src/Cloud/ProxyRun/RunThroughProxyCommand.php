<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\ProxyRun;

use Ackroyd\Answer\ReportCloudCallFailed;
use Ackroyd\Answer\ReportProductionNotConfirmed;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Answer\ReportTunnelFailed;
use Ackroyd\Core\ConfirmProduction;
use Ackroyd\Core\Kind;
use Turnout\Console\AnswersQuestions;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Console\Terminal;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:proxy:run -- <program>`: a proxy through an environment for one command, so its requests
 * leave from the environment's address; closed when the command ends, the command's exit code
 * passed through. Kind `exec`: it runs any command given, so it is allowed as carefully as a shell.
 *
 * @implements AnswersQuestions<RunThroughProxyInput>
 */
#[Command(
    'cloud:proxy:run',
    'Runs a command with a SOCKS proxy through an environment in ALL_PROXY, then closes the proxy',
    tags: [Kind::Exec],
)]
final readonly class RunThroughProxyCommand implements AnswersQuestions
{
    /** @return Pipeline<RunThroughProxyInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(RunThroughProxyInput::class, 'cloud:proxy:run command')
            ->pipe(CheckProduction::class)
            ->pipe(OpenRunProxy::class)
            ->pipe(CheckEgress::class)
            ->pipe(RunCommand::class)
            ->pipe(SayRan::class)
            ->pipeError(ReportProductionNotConfirmed::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(ReportTunnelFailed::class)
            ->pipeError(SomethingBroke::class);
    }

    public function answers(Terminal $terminal, object $input): array
    {
        return [ConfirmProduction::answeredOn($terminal)];
    }
}
