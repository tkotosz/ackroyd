<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\Sql\Statements;
use Tkotosz\NoThrow\NoThrow;

/** The server protected: a time limit on the statement, and a LIMIT when a SELECT has none (layer 4). */
final readonly class LimitStatement
{
    #[NoThrow]
    public function __construct(private Statements $statements)
    {
    }

    #[NoThrow]
    public function __invoke(Query $query): LimitedQuery
    {
        return new LimitedQuery(
            $query,
            $this->statements->limited($query->statement, $query->rows, $query->seconds),
            $this->statements->addsLimit($query->statement),
        );
    }
}
