<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * What to read, checked: the logs (none: every Magento log, each node's own), where, the filters
 * (`since` and `until` as `YYYY-MM-DDTHH:MM:SS`, UTC), how many entries, whether to count them
 * instead (`per` day, hour or minute), and whether to follow them after (only named logs).
 */
final readonly class LogRequest
{
    /** @param list<string> $logs */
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
        public ?string $until = null,
        public string $per = 'day',
    ) {
    }

    /** The logs as a message names them: `exception`, `exception, system`, or `the Magento logs`. */
    #[NoThrow]
    public function named(): string
    {
        return $this->logs === [] ? 'the Magento logs' : implode(', ', $this->logs);
    }
}
