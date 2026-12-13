<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:db:query <statement>`: one read-only statement, through four layers of safety (the
 * README). The rules (layer 3) and the limits (layer 4) are built; the read-only user (layer 1)
 * and the read-only transaction (layer 2) are steps not ported yet.
 */
#[Command('cloud:db:query', 'Runs one read-only statement on an environment\'s database', tags: [Kind::Read])]
final readonly class QueryCommand
{
    /** @return Pipeline<QueryInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(QueryInput::class, 'cloud:db:query command')
            ->pipe(ReadStatement::class)
            ->pipe(CheckOnlyReads::class)
            ->pipe(CheckClauses::class)
            ->pipe(LimitStatement::class)
            ->pipe(FindReadOnlyUser::class)
            ->pipe(RunReadOnly::class)
            ->pipeError(ReportBadLimit::class)
            ->pipeError(ReportStatementRefused::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(SomethingBroke::class);
    }
}
