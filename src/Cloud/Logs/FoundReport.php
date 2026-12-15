<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;

/** A report found: on which node, where, and what it holds. */
final readonly class FoundReport
{
    #[NoThrow]
    public function __construct(public string $id, public string $node, public string $path, public string $content)
    {
    }
}
