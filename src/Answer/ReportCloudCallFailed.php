<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** `magento-cloud` failed: what was asked and what it said, exit code CLOUD_FAILED. */
final readonly class ReportCloudCallFailed
{
    public function __invoke(CloudCallFailed $failed): Outcome
    {
        $lines = ["magento-cloud $failed->call failed (exit code $failed->exitCode)."];
        if ($failed->said !== '') {
            $lines[] = $failed->said;
        }
        $lines[] = 'Is magento-cloud logged in (magento-cloud auth:info), and are the project and environment right?';

        return Outcome::failure(...$lines)->exitingWith(ExitCode::CLOUD_FAILED);
    }
}
