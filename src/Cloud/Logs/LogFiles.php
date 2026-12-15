<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;

/** Every node's log files, and how many nodes were asked. */
final readonly class LogFiles
{
    /** @param list<LogFile> $files */
    #[NoThrow]
    public function __construct(public array $files, public int $nodes)
    {
    }
}
