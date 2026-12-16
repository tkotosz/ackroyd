<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\ExitCode;
use Turnout\Console\Outcome;

/**
 * The statement did not run: a write the read-only transaction refused is STATEMENT_REFUSED, as
 * a rule's refusal is; a statement past its time limit says how to give it more; anything else
 * (a syntax error, no connection) is a failure, with what the database said.
 */
final readonly class ReportStatementFailed
{
    public function __invoke(StatementFailed $failed): Outcome
    {
        $where = $failed->relationship === '' ? 'the environment' : $failed->relationship;

        return match ($failed->code) {
            QueryScript::READ_ONLY_TRANSACTION => Outcome::failure(
                "The database refused the statement: it writes, in a read-only transaction ($where).",
                $failed->message,
            )->exitingWith(ExitCode::STATEMENT_REFUSED),
            QueryScript::STATEMENT_TIMEOUT => Outcome::failure(
                "The statement ran longer than {$failed->query->query->seconds} seconds on $where and was stopped.",
                'Give it longer with --seconds, or make it lighter (a narrower WHERE, an index).',
            ),
            default => Outcome::failure("The statement failed on $where.", $failed->message),
        };
    }
}
