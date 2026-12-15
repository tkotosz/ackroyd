<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** The environment has no RabbitMQ relationship: exit code NOT_FOUND. */
final readonly class ReportNoRabbitMq
{
    public function __invoke(NoRabbitMq $none): Outcome
    {
        return Outcome::failure(
            "The environment has no RabbitMQ: its relationships have no $none->property.",
            'Are the project and environment right? magento-cloud relationships shows what it has.',
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
