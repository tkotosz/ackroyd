<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Tkotosz\NoThrow\NoThrow;

/**
 * A deploy's log and what `activity:get` says of it (its properties by name: `type`, `state`,
 * `result`, `failure_reason`, `created_at`, `completed_at`, `text`, `parameters`, …), and
 * how many of the log's last lines to show.
 */
final readonly class DeployLog
{
    /** @param array<string, string> $properties */
    #[NoThrow]
    public function __construct(public string $id, public array $properties, public string $log, public int $lines)
    {
    }
}
