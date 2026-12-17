<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** A URL purge the service's VCL refused: why, and the purge that works, exit code FASTLY_FAILED. */
final readonly class ReportUrlPurgeRefused
{
    public function __invoke(UrlPurgeRefused $refused): Outcome
    {
        $said = $refused->said === '' ? '' : ": $refused->said";

        return Outcome::failure(
            "Fastly refused to purge $refused->url (HTTP 403$said).",
            'A URL purge runs through the service\'s own VCL, which refused it (the token was not the problem). '
            . 'Purge the surrogate key of what it shows (--key), as Adobe Commerce does, or everything (--all).',
        )->exitingWith(ExitCode::FASTLY_FAILED);
    }
}
