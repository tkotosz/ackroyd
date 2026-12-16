<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/**
 * The database (or PDO on the node) did not run the statement: MariaDB's error number (0 when it
 * has none: no connection, …) and its message.
 */
final readonly class StatementFailed implements DomainError
{
    #[NoThrow]
    public function __construct(
        public LimitedQuery $query,
        public string $relationship,
        public int $code,
        public string $message,
    ) {
    }
}
