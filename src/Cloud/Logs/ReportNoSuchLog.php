<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** No node has the log: where it was looked for, exit code NOT_FOUND. */
final readonly class ReportNoSuchLog
{
    public function __invoke(NoSuchLog $none): Outcome
    {
        return Outcome::failure(
            "No node has the log $none->log ($none->path).",
            'A Magento log is named as in var/log (exception, system, debug), a platform one as '
            . 'platform/<name> (platform/access, platform/error, platform/cron).',
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
