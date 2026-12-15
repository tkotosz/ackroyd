<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * What to read, checked: the logs, where, the filters (`since` as `YYYY-MM-DDTHH:MM:SS`, UTC), how
 * many entries, whether to count them a day instead, and whether to follow them after.
 */
final readonly class LogRequest
{
    /** @param non-empty-list<string> $logs */
    #[NoThrow]
    public function __construct(
        public Target $target,
        public array $logs,
        public ?string $since,
        public ?string $level,
        public ?string $grep,
        public int $lines,
        public bool $follow = false,
        public bool $count = false,
    ) {
    }

    /** The logs as a message names them: `exception`, or `exception, system`. */
    #[NoThrow]
    public function named(): string
    {
        return implode(', ', $this->logs);
    }
}
