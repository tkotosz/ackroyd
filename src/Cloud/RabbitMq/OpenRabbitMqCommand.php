<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:rabbitmq:open`: RabbitMQ's admin page (port 15672 on the relationship's host) forwarded
 * to a local port, kept as a tunnel; its URL and the login from the relationship printed,
 * `--browser` opens it. A skeleton: its steps are named, none is ported yet.
 */
#[Command(
    'cloud:rabbitmq:open',
    'Forwards RabbitMQ\'s admin page to a local port, and prints its address and login',
    tags: [Kind::Tunnel],
)]
final readonly class OpenRabbitMqCommand
{
    /** @return Pipeline<OpenRabbitMqInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(OpenRabbitMqInput::class, 'cloud:rabbitmq:open command')
            ->pipe(FindRabbitMq::class)
            ->pipe(ForwardAdminPage::class)
            ->pipe(ShowAdminPage::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(SomethingBroke::class);
    }
}
