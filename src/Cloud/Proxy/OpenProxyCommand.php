<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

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
 * `cloud:proxy:open`: an outbound SOCKS proxy through an environment (`ssh -D`), in the
 * background, so requests leave from the environment's address (an allowlisted API, a service
 * only the environment reaches). The complete example every other command is ported after.
 *
 * @implements AnswersQuestions<OpenProxyInput>
 */
#[Command('cloud:proxy:open', 'Opens a SOCKS proxy through an environment, in the background', tags: [Kind::Tunnel])]
final readonly class OpenProxyCommand implements AnswersQuestions
{
    /** @return Pipeline<OpenProxyInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(OpenProxyInput::class, 'Open a proxy command')
            ->pipe(CheckProduction::class)
            ->pipe(ToTarget::class)
            ->pipe(LoadSshCertificate::class)
            ->pipe(FindSshAddress::class)
            ->pipe(StartProxy::class)
            ->pipe(CheckEgress::class)
            ->pipe(SayProxyOpened::class)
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
