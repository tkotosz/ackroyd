<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\Sql\Error\KindNotAllowed;
use Ackroyd\Core\Sql\Statements;
use Tkotosz\NoThrow\NoThrow;

/** Only a statement that reads: SELECT, SHOW, DESCRIBE, EXPLAIN, WITH, nothing that writes in it. */
final readonly class CheckOnlyReads
{
    #[NoThrow]
    public function __construct(private Statements $statements)
    {
    }

    #[NoThrow]
    public function __invoke(Query $query): Query|KindNotAllowed
    {
        $checked = $this->statements->onlyReads($query->statement);

        return $checked instanceof KindNotAllowed ? $checked : $query;
    }
}
