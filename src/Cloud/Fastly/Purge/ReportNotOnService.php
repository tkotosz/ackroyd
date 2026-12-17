<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** The URL is not the service's: nothing purged, its domains said, exit code NOT_FOUND. */
final readonly class ReportNotOnService
{
    public function __invoke(NotOnService $not): Outcome
    {
        return Outcome::failure(
            "$not->host is not a domain of Fastly service $not->service: nothing was purged.",
            $not->domains === []
                ? 'Its active version has no domains.'
                : 'Its domains: ' . implode(', ', $not->domains) . '.',
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
