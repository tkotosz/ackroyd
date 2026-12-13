<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\Sql\Statement;
use Tkotosz\NoThrow\NoThrow;

/** The command line, its one statement read. */
final readonly class Query
{
    /**
     * @param positive-int $rows
     * @param positive-int $seconds
     */
    #[NoThrow]
    public function __construct(
        public QueryInput $input,
        public Statement $statement,
        public int $rows,
        public int $seconds,
    ) {
    }
}
