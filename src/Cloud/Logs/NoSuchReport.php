<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No node has the report. */
final readonly class NoSuchReport implements DomainError
{
    #[NoThrow]
    public function __construct(public string $id, public int $nodes)
    {
    }
}
