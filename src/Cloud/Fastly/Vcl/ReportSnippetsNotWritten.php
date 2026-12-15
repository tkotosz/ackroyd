<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Turnout\Console\Outcome;

/** The snippets' folder could not be written: why, exit code 1. */
final readonly class ReportSnippetsNotWritten
{
    public function __invoke(SnippetsNotWritten $failed): Outcome
    {
        return Outcome::failure("Can't write the snippets to $failed->folder: $failed->reason");
    }
}
