<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * What to read, checked: the log, where, the filters (`since` as `YYYY-MM-DDTHH:MM:SS`, UTC), how
 * many entries, and whether to follow it after.
 */
final readonly class LogRequest
{
    #[NoThrow]
    public function __construct(
        public Target $target,
        public string $log,
        public ?string $since,
        public ?string $level,
        public ?string $grep,
        public int $lines,
        public bool $follow = false,
    ) {
    }
}
