<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\TunnelNotFound;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** No tunnel has that id: exit code NOT_FOUND, and where to see the ids. */
final readonly class ReportTunnelNotFound
{
    public function __invoke(TunnelNotFound $notFound): Outcome
    {
        return Outcome::failure("No tunnel $notFound->id: cloud:tunnel:list shows the tunnels and their ids.")
            ->exitingWith(ExitCode::NOT_FOUND);
    }
}
