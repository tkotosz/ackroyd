<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Answer\ReportCloudCallFailed;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:db:query <statement>`: one read-only statement, through the layers of safety the README
 * names: the rules (layer 3) and the limits (layer 4) here, then run on the environment, on its
 * replica when it has one, in a read-only transaction (layers 1 and 2). The rows are printed, kept
 * nowhere.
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
            ->pipe(RunReadOnly::class)
            ->pipe(ShowRows::class)
            ->pipeError(ReportBadLimit::class)
            ->pipeError(ReportStatementRefused::class)
            ->pipeError(ReportNoDatabase::class)
            ->pipeError(ReportStatementFailed::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
