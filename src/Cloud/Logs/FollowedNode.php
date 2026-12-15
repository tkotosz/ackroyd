<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

/**
 * One node's followed log, read as it arrives (LogScript's `follow`): the pieces put together
 * into lines, and the lines into entries. An entry is whole once the next one begins or a tick
 * comes, since the script prints it only then.
 */
final class FollowedNode
{
    private string $partial = '';

    /** @var list<string>|null the entry being read, its first line first */
    private ?array $entry = null;

    public ?string $missing = null;

    public function __construct(public readonly string $node)
    {
    }

    /**
     * The entries made whole by what arrived.
     *
     * @return list<list<string>>
     */
    public function take(string $arrived): array
    {
        $lines = explode("\n", $this->partial . $arrived);
        $this->partial = array_pop($lines);
        $whole = [];
        foreach ($lines as $line) {
            if (str_starts_with($line, LogScript::MISSING)) {
                $this->missing = substr($line, 1);
            } elseif (str_starts_with($line, LogScript::ENTRY) || $line === LogScript::TICK) {
                if ($this->entry !== null) {
                    $whole[] = self::trimmed($this->entry);
                }
                $parts = explode("\t", $line, 2);
                $this->entry = $line === LogScript::TICK ? null : [$parts[1] ?? ''];
            } elseif ($this->entry !== null) {
                $this->entry[] = $line;
            }
        }

        return $whole;
    }

    /**
     * An entry without the empty lines that end it (logs that put one between their entries).
     *
     * @param list<string> $entry
     * @return list<string>
     */
    private static function trimmed(array $entry): array
    {
        while (count($entry) > 1 && end($entry) === '') {
            array_pop($entry);
        }

        return $entry;
    }
}
