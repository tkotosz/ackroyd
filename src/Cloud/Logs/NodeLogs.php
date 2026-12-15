<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;

/** The request, and what each node gave. */
final readonly class NodeLogs
{
    /** @param non-empty-list<NodeLog> $nodes */
    #[NoThrow]
    public function __construct(public LogRequest $request, public array $nodes)
    {
    }
}
