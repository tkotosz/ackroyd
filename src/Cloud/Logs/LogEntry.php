<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;

/**
 * One entry of a log: its node, its log, its time (`YYYY-MM-DDTHH:MM:SS`, empty when it has
 * none), its lines.
 */
final readonly class LogEntry
{
    /** @param non-empty-list<string> $lines */
    #[NoThrow]
    public function __construct(public string $node, public string $log, public string $time, public array $lines)
    {
    }
}
