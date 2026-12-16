<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * The rows as a table, its columns as the statement named them (a name given twice numbered, so
 * `--format json` keeps every value); a note saying where they were read, and when the LIMIT
 * added may have cut them.
 */
final readonly class ShowRows
{
    public function __invoke(Rows $read): Outcome
    {
        $count = count($read->rows);
        $said = ($count === 1 ? '1 row' : "$count rows") . " read from $read->relationship"
            . ($read->relationship === QueryScript::RELATIONSHIPS[0] ? ' (a replica)' : '')
            . ', in a read-only transaction.';
        $rows = $read->query->query->rows;
        if ($read->query->limitAdded && $count >= $rows) {
            $said .= " The statement had no LIMIT: LIMIT $rows was added, there may be more (--rows).";
        }

        return Outcome::table(new Table(self::named($read->columns), $read->rows))->with(Tone::Note, $said);
    }

    /**
     * @param list<string> $columns
     * @return list<string>
     */
    #[NoThrow]
    private static function named(array $columns): array
    {
        $named = [];
        $seen = [];
        foreach ($columns as $column) {
            $seen[$column] = ($seen[$column] ?? 0) + 1;
            $named[] = $seen[$column] === 1 ? $column : "$column ({$seen[$column]})";
        }

        return $named;
    }
}
