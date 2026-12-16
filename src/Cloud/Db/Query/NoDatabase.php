<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The environment has no database relationship (`database-slave` or `database`). */
final readonly class NoDatabase implements DomainError
{
    /** @param list<string> $relationships the ones it has */
    #[NoThrow]
    public function __construct(public array $relationships)
    {
    }
}
