<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Sql\Error\ClauseNotAllowed;
use Ackroyd\Core\Sql\Error\EmptyStatement;
use Ackroyd\Core\Sql\Error\ExecutableComment;
use Ackroyd\Core\Sql\Error\KindNotAllowed;
use Ackroyd\Core\Sql\Error\MoreThanOneStatement;
use Ackroyd\Core\Sql\Error\UnfinishedStatement;
use Turnout\Console\Outcome;

/** A statement a rule refuses: which rule and why, exit code STATEMENT_REFUSED. */
final readonly class ReportStatementRefused
{
    public function __invoke(
        EmptyStatement|MoreThanOneStatement|UnfinishedStatement|ExecutableComment|KindNotAllowed|ClauseNotAllowed $why,
    ): Outcome {
        $said = match (true) {
            $why instanceof EmptyStatement => 'There is no statement: it is empty, or only comments.',
            $why instanceof MoreThanOneStatement => "There are $why->count statements: one is run at a time.",
            $why instanceof UnfinishedStatement => "The statement has $why->what that is never closed.",
            $why instanceof ExecutableComment
                => 'The statement has a /*! … */ comment, which MariaDB runs: not allowed.',
            $why instanceof KindNotAllowed
                => "$why->kind is not a statement that only reads: "
                . 'SELECT, SHOW, DESCRIBE, EXPLAIN or WITH … SELECT.',
            $why instanceof ClauseNotAllowed
                => "$why->clause is not allowed in a read: it writes a file, takes a lock or holds the server.",
        };

        return Outcome::failure($said)->exitingWith(ExitCode::STATEMENT_REFUSED);
    }
}
