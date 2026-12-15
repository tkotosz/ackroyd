<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** The request, what each node gave, and the nodes (to follow them after). */
final readonly class NodeLogs
{
    /**
     * @param non-empty-list<NodeLog> $nodes
     * @param list<Target> $targets
     */
    #[NoThrow]
    public function __construct(public LogRequest $request, public array $nodes, public array $targets = [])
    {
    }
}
