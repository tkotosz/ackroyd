<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\CloudProblem;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/**
 * `magento-cloud` failed, exit code CLOUD_FAILED. A reason it gives often is said in Ackroyd's own
 * words, with what to do in Ackroyd (`-p`, `-e`); anything else as `magento-cloud` said it, its
 * own advice left out: it suits its own commands, and some of it (`set-remote`) changes a Git
 * repository.
 */
final readonly class ReportCloudCallFailed
{
    public function __invoke(CloudCallFailed $failed): Outcome
    {
        $lines = match ($failed->problem) {
            CloudProblem::NotLoggedIn => [
                'magento-cloud is not logged in, or its login expired.',
                'Log in with magento-cloud login (Ackroyd uses its login and never logs in itself).',
            ],
            CloudProblem::NoProject => [
                'No project was named, and magento-cloud can\'t tell one from this folder.',
                'Name it with -p <project id> (or set MAGENTO_CLOUD_PROJECT); magento-cloud project:list lists them.',
            ],
            CloudProblem::ProjectNotFound => [
                ...self::said($failed),
                'Name one of them with -p <project id>.',
            ],
            CloudProblem::NoEnvironment => [
                'No environment was named, and magento-cloud can\'t tell one from this folder.',
                'Name it with -e <environment>; magento-cloud environment:list -p <project id> lists them.',
            ],
            CloudProblem::EnvironmentNotFound => [
                ...self::said($failed),
                'Name one of the project\'s with -e; magento-cloud environment:list -p <project id> lists them.',
            ],
            CloudProblem::Other => [
                "magento-cloud $failed->call failed (exit code $failed->exitCode)"
                . ($failed->said === '' ? '.' : ', saying:'),
                ...self::said($failed),
                'Is magento-cloud logged in (magento-cloud auth:info), and are the project and environment right?',
            ],
        };

        return Outcome::failure(...$lines)->exitingWith(ExitCode::CLOUD_FAILED);
    }

    /** @return list<string> */
    private static function said(CloudCallFailed $failed): array
    {
        return $failed->said === '' ? [] : [$failed->said];
    }
}
