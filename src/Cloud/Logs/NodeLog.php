<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;

/**
 * What one node gave for one log: its entries (the last ones that matched), how many matched,
 * with `--count` how many a period (day, hour or minute), the file it lacks; or that its awk
 * can't compile `--grep`.
 */
final readonly class NodeLog
{
    /**
     * @param list<LogEntry> $entries
     * @param array<string, int> $periods entries that matched by period (`YYYY-MM-DD`, `YYYY-MM-DDTHH` or
     *     `YYYY-MM-DDTHH:MM`, empty for no time)
     */
    #[NoThrow]
    public function __construct(
        public string $node,
        public string $log,
        public array $entries = [],
        public int $matched = 0,
        public ?string $missing = null,
        public bool $badGrep = false,
        public array $periods = [],
    ) {
    }

    /**
     * What the node's script printed for every log (LogScript says how), read back: each log's
     * part begins with `\031<log>`.
     *
     * @return list<self>
     */
    #[NoThrow]
    public static function readAll(string $node, string $printed): array
    {
        $logs = [];
        $log = null;
        $part = '';
        foreach (explode("\n", $printed) as $line) {
            if ($line === LogScript::BAD_GREP) {
                return [new self($node, '', badGrep: true)];
            }
            if (str_starts_with($line, LogScript::LOG)) {
                if ($log !== null) {
                    $logs[] = self::read($node, $log, $part);
                }
                $log = substr($line, 1);
                $part = '';
                continue;
            }
            $part .= "$line\n";
        }
        if ($log !== null) {
            $logs[] = self::read($node, $log, $part);
        }

        return $logs;
    }

    /** What the node's script printed for one log, read back. */
    #[NoThrow]
    public static function read(string $node, string $log, string $printed): self
    {
        $entries = [];
        $matched = 0;
        $periods = [];
        $time = null;
        $first = '';
        $rest = [];
        foreach (explode("\n", $printed) as $line) {
            if (str_starts_with($line, LogScript::MISSING)) {
                return new self($node, $log, missing: substr($line, 1));
            }
            if (str_starts_with($line, LogScript::MATCHED)) {
                $matched = (int) substr($line, 1);
                continue;
            }
            if (str_starts_with($line, LogScript::PERIOD)) {
                $parts = explode("\t", substr($line, 1), 2);
                $periods[$parts[0]] = (int) ($parts[1] ?? 0);
                continue;
            }
            if (str_starts_with($line, LogScript::ENTRY)) {
                if ($time !== null) {
                    $entries[] = self::entry($node, $log, $time, $first, $rest);
                }
                $parts = explode("\t", substr($line, 1), 2);
                $time = $parts[0];
                $first = $parts[1] ?? '';
                $rest = [];
                continue;
            }
            if ($time !== null) {
                $rest[] = $line;
            }
        }
        if ($time !== null) {
            $entries[] = self::entry($node, $log, $time, $first, $rest);
        }

        return new self($node, $log, $entries, $matched, periods: $periods);
    }

    /**
     * An entry without the empty lines that end it (logs that put one between their entries).
     *
     * @param list<string> $rest the lines after the first
     */
    #[NoThrow]
    private static function entry(string $node, string $log, string $time, string $first, array $rest): LogEntry
    {
        while ($rest !== [] && end($rest) === '') {
            array_pop($rest);
        }

        return new LogEntry($node, $log, $time, [$first, ...$rest]);
    }
}
