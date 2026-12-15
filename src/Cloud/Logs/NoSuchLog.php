<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No node has the log's file (or any of the logs' files). */
final readonly class NoSuchLog implements DomainError
{
    /**
     * @param non-empty-list<string> $logs
     * @param string $path where it was looked for (the first log, on the first node)
     */
    #[NoThrow]
    public function __construct(public array $logs, public string $path)
    {
    }
}
