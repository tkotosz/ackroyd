<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** No node has the log (or any of the logs): where it was looked for, exit code NOT_FOUND. */
final readonly class ReportNoSuchLog
{
    public function __invoke(NoSuchLog $none): Outcome
    {
        return Outcome::failure(
            match (count($none->logs)) {
                0 => "No node has a Magento log (no .log file under $none->path).",
                1 => "No node has the log {$none->logs[0]} ($none->path).",
                default => 'No node has any of the logs ' . implode(', ', $none->logs) . " ($none->path, …).",
            },
            'A Magento log is named as in var/log (exception, system, debug), a platform one as '
            . 'platform/<name> (platform/access, platform/error, platform/cron); cloud:logs:list shows them.',
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
