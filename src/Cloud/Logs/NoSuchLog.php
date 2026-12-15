<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No node has the log's file. */
final readonly class NoSuchLog implements DomainError
{
    /** @param string $path where it was looked for (on the first node) */
    #[NoThrow]
    public function __construct(public string $log, public string $path)
    {
    }
}
