<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\Report;

/** Lines of a followed log to print now, as they come (each prefixed with its node when more are followed). */
final readonly class NewEntries implements Report
{
    /** @param list<string> $lines */
    #[NoThrow]
    public function __construct(public array $lines)
    {
    }
}
