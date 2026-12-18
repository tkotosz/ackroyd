<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No node has the log's file (or any of the logs' files, or any Magento log when none was named). */
final readonly class NoSuchLog implements DomainError
{
    /**
     * @param list<string> $logs the logs named; none: every Magento log
     * @param string $path where it was looked for (the first log, on the first node; `var/log` for
     *     every Magento log)
     */
    #[NoThrow]
    public function __construct(public array $logs, public string $path)
    {
    }
}
