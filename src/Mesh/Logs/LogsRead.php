<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Tkotosz\NoThrow\NoThrow;

/** The logs of the time asked for, summed up. */
final readonly class LogsRead
{
    #[NoThrow]
    public function __construct(public LogsFound $found, public Summary $summary)
    {
    }
}
