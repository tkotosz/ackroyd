<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\TunnelFailed;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** `ssh` could not open or close the tunnel: what and why, exit code TUNNEL_FAILED. */
final readonly class ReportTunnelFailed
{
    public function __invoke(TunnelFailed $failed): Outcome
    {
        $lines = ["Can't $failed->what (ssh exit code $failed->exitCode)."];
        if ($failed->said !== '') {
            $lines[] = $failed->said;
        }

        return Outcome::failure(...$lines)->exitingWith(ExitCode::TUNNEL_FAILED);
    }
}
