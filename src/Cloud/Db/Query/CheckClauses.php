<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\Sql\Error\ClauseNotAllowed;
use Ackroyd\Core\Sql\Statements;
use Tkotosz\NoThrow\NoThrow;

/** No INTO OUTFILE, FOR UPDATE, GET_LOCK() and the like. */
final readonly class CheckClauses
{
    #[NoThrow]
    public function __construct(private Statements $statements)
    {
    }

    #[NoThrow]
    public function __invoke(Query $query): Query|ClauseNotAllowed
    {
        $checked = $this->statements->noForbiddenClause($query->statement);

        return $checked instanceof ClauseNotAllowed ? $checked : $query;
    }
}
