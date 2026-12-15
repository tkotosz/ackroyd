<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;

/**
 * What one node gave: its entries (the last ones that matched), how many matched, the file it
 * lacks, or that its awk can't compile `--grep`.
 */
final readonly class NodeLog
{
    /** @param list<LogEntry> $entries */
    #[NoThrow]
    public function __construct(
        public string $node,
        public array $entries = [],
        public int $matched = 0,
        public ?string $missing = null,
        public bool $badGrep = false,
    ) {
    }

    /** What the node's script printed (LogScript says how), read back. */
    #[NoThrow]
    public static function read(string $node, string $printed): self
    {
        $entries = [];
        $matched = 0;
        $time = null;
        $first = '';
        $rest = [];
        foreach (explode("\n", $printed) as $line) {
            if ($line === LogScript::BAD_GREP) {
                return new self($node, badGrep: true);
            }
            if (str_starts_with($line, LogScript::MISSING)) {
                return new self($node, missing: substr($line, 1));
            }
            if (str_starts_with($line, LogScript::MATCHED)) {
                $matched = (int) substr($line, 1);
                continue;
            }
            if (str_starts_with($line, LogScript::ENTRY)) {
                if ($time !== null) {
                    $entries[] = self::entry($node, $time, $first, $rest);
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
            $entries[] = self::entry($node, $time, $first, $rest);
        }

        return new self($node, $entries, $matched);
    }

    /**
     * An entry without the empty lines that end it (logs that put one between their entries).
     *
     * @param list<string> $rest the lines after the first
     */
    #[NoThrow]
    private static function entry(string $node, string $time, string $first, array $rest): LogEntry
    {
        while ($rest !== [] && end($rest) === '') {
            array_pop($rest);
        }

        return new LogEntry($node, $time, [$first, ...$rest]);
    }
}
