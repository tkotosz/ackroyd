<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use DateTimeImmutable;
use Tkotosz\NoThrow\NoThrow;

/** The command line, checked: the time asked for, and its pieces. */
final readonly class LogsAsked
{
    /** @param non-empty-list<Window> $windows */
    #[NoThrow]
    public function __construct(
        public ShowMeshLogsInput $input,
        public DateTimeImmutable $from,
        public DateTimeImmutable $to,
        public array $windows,
    ) {
    }
}
