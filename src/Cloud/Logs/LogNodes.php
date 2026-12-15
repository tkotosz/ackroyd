<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** The request, and the nodes to read it on. */
final readonly class LogNodes
{
    /** @param list<Target> $nodes */
    #[NoThrow]
    public function __construct(public LogRequest $request, public array $nodes)
    {
    }
}
