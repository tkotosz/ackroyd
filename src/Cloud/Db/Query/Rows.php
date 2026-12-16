<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Tkotosz\NoThrow\NoThrow;

/** What the statement read: from which relationship, its columns and rows, each a value per column. */
final readonly class Rows
{
    /**
     * @param list<string> $columns
     * @param list<list<scalar|null>> $rows
     */
    #[NoThrow]
    public function __construct(
        public LimitedQuery $query,
        public string $relationship,
        public array $columns,
        public array $rows,
    ) {
    }
}
