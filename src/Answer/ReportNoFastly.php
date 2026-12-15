<?php

declare(strict_types=1);

namespace Ackroyd\Answer;

use Ackroyd\Core\Error\NoFastly;
use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/** The environment has no Fastly credentials: exit code NOT_FOUND. */
final readonly class ReportNoFastly
{
    public function __invoke(NoFastly $none): Outcome
    {
        $environment = $none->target->environment ?? 'The environment';

        return Outcome::failure(
            "$environment has no Fastly credentials: neither Adobe Commerce's Fastly variables nor "
            . '/mnt/shared/fastly_tokens.txt.',
            'Fastly is on the environments that serve through it (Pro production and staging), not on '
            . 'integration ones.',
        )->exitingWith(ExitCode::NOT_FOUND);
    }
}
