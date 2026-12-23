<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** No such deploy: exit code NOT_FOUND. */
final readonly class ReportNoSuchDeploy
{
    public function __invoke(NoSuchDeploy $none): Outcome
    {
        return Outcome::failure(
            $none->id === null ? 'No deploy on the environment yet.' : "No activity $none->id on the project.",
            'cloud:deploys lists the environment\'s latest deploys and their ids.',
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
