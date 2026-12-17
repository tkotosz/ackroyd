<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\NoMesh;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** The workspace has no API Mesh, exit code NOT_FOUND. */
final readonly class ReportNoMesh
{
    public function __invoke(NoMesh $none): Outcome
    {
        $lines = ["The $none->workspace has no API Mesh."];
        if ($none->said !== '') {
            $lines[] = $none->said;
        }

        return Outcome::failure(...$lines)->exitingWith(ExitCode::NOT_FOUND);
    }
}
