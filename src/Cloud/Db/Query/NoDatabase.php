<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The environment has none of the database relationships looked for (`database-slave`, `database`). */
final readonly class NoDatabase implements DomainError
{
    /**
     * @param non-empty-list<string> $wanted the ones looked for
     * @param list<string> $relationships the ones it has
     */
    #[NoThrow]
    public function __construct(public array $wanted, public array $relationships)
    {
    }
}
