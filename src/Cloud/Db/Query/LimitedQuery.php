<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Tkotosz\NoThrow\NoThrow;

/** The statement as it will be sent: with its time limit, and a LIMIT when it had none (`limitAdded`). */
final readonly class LimitedQuery
{
    #[NoThrow]
    public function __construct(public Query $query, public string $sql, public bool $limitAdded)
    {
    }
}
