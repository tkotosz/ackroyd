<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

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
 * `cloud:rabbitmq:open`: RabbitMQ's admin page (port 15672 on the relationship's host) forwarded
 * to a local port, kept as a tunnel; its URL printed, the login from the relationship checked
 * first and printed only with `--show-login`; `--browser` opens it.
 *
 * @implements AnswersQuestions<OpenRabbitMqInput>
 */
#[Command(
    'cloud:rabbitmq:open',
    'Forwards RabbitMQ\'s admin page to a local port and checks its login (--show-login prints it)',
    tags: [Kind::Tunnel],
)]
final readonly class OpenRabbitMqCommand implements AnswersQuestions
{
    /** @return Pipeline<OpenRabbitMqInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(OpenRabbitMqInput::class, 'cloud:rabbitmq:open command')
            ->pipe(CheckProduction::class)
            ->pipe(FindRabbitMq::class)
            ->pipe(LoadSshCertificate::class)
            ->pipe(FindSshAddress::class)
            ->pipe(ForwardAdminPage::class)
            ->pipe(CheckLogin::class)
            ->pipe(ShowAdminPage::class)
            ->pipeError(ReportProductionNotConfirmed::class)
            ->pipeError(ReportNoRabbitMq::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(ReportTunnelFailed::class)
            ->pipeError(ReportLoginFailed::class)
            ->pipeError(SomethingBroke::class);
    }

    public function answers(Terminal $terminal, object $input): array
    {
        return [ConfirmProduction::answeredOn($terminal)];
    }
}
