<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Core\Since;
use DateTimeImmutable;
use Tkotosz\NoThrow\NoThrow;

/**
 * The time asked for, checked before anything is asked, and split into the pieces the API takes:
 * 30 minutes at most, one at least (a last piece shorter than that starts a minute before its
 * end), within the last 30 days (as long as Adobe keeps a mesh's logs), ending a minute ago at
 * the latest (a later `--until` is brought back to it).
 */
final readonly class CheckWindow
{
    public const int LONGEST = 30 * 60;
    public const int SHORTEST = 60;
    public const string TIME = 'a time, UTC (2026-12-14 08:00) or how long ago (90m, 2h, 1d)';

    #[NoThrow]
    public function __construct(private Since $since)
    {
    }

    #[NoThrow]
    public function __invoke(ShowMeshLogsInput $input): LogsAsked|BadMeshLogOptions
    {
        $now = $this->since->now();
        $latest = $now->modify('-' . self::SHORTEST . ' seconds');
        $from = $this->since->time($input->since);
        $to = $input->until === null ? $latest : $this->since->time($input->until);
        $problems = [];
        if ($from === null) {
            $problems['since'] = self::TIME;
        }
        if ($to === null) {
            $problems['until'] = self::TIME;
        }
        if ($from === null || $to === null) {
            return new BadMeshLogOptions($problems);
        }
        $to = min($to, $latest);
        if ($from < $now->modify('-30 days')) {
            return new BadMeshLogOptions(['since' => 'within the last 30 days: Adobe keeps a mesh\'s logs that long']);
        }
        if ($to->getTimestamp() - $from->getTimestamp() < self::SHORTEST) {
            return new BadMeshLogOptions([
                'until' => 'at least a minute after --since, and a minute ago at the latest (the logs reach no closer)',
            ]);
        }

        return new LogsAsked($input, $from, $to, self::windows($from, $to));
    }

    /** @return non-empty-list<Window> */
    #[NoThrow]
    public static function windows(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $windows = [];
        $start = $from;
        do {
            $end = min($start->modify('+' . self::LONGEST . ' seconds'), $to);
            if ($end->getTimestamp() - $start->getTimestamp() < self::SHORTEST) {
                $start = $end->modify('-' . self::SHORTEST . ' seconds');
            }
            $windows[] = new Window($start, $end);
            $start = $end;
        } while ($start < $to);

        return $windows;
    }
}
