<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** The admin page did not answer or took no login: exit code TUNNEL_FAILED. */
final readonly class ReportLoginFailed
{
    public function __invoke(LoginFailed $failed): Outcome
    {
        return Outcome::failure(
            "RabbitMQ's admin page ($failed->url) $failed->reason.",
            $failed->closed
                ? 'The tunnel opened for it is closed again.'
                : 'The tunnel was already open: cloud:tunnel:close closes it, then try again.',
        )->exitingWith(ExitCode::TUNNEL_FAILED);
    }
}
