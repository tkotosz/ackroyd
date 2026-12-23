<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * The deploys as a table, the latest first: when each started and finished (UTC), what it was,
 * how it ended, how long its build and deploy took, and what it was said to be.
 */
final readonly class ShowDeploys
{
    public const array COLUMNS = ['id', 'started', 'finished', 'type', 'result', 'build', 'deploy', 'description'];

    public function __invoke(Deploys $found): Outcome
    {
        $rows = array_map(static fn (Deploy $deploy): array => [
            'id' => $deploy->id,
            'started' => $deploy->started,
            'finished' => $deploy->finished,
            'type' => $deploy->type,
            'result' => $deploy->result,
            'build' => self::duration($deploy->build),
            'deploy' => self::duration($deploy->deploy),
            'description' => $deploy->description,
        ], $found->deploys);
        $deploys = $found->failed ? 'failed deploy' : 'deploy';
        $notes = $rows === []
            ? ["No $deploys found."]
            : [
                count($rows) . " $deploys" . (count($rows) === 1 ? '' : 's') . ', the latest first, times in UTC; '
                . 'cloud:deploys:log <id> shows one\'s log.',
            ];
        if (count($rows) === $found->limit) {
            $notes[] = $found->limit < FindDeploys::MOST
                ? "Only the latest $found->limit: --limit (at most " . FindDeploys::MOST . ') shows more.'
                : "Only the latest $found->limit.";
        }

        return Outcome::table(Table::of($rows, self::COLUMNS))->with(Tone::Note, ...$notes);
    }

    /** Seconds as a person reads them: `45s`, `8m 09s`; nothing when there were none. */
    #[NoThrow]
    private static function duration(?float $seconds): ?string
    {
        if ($seconds === null) {
            return null;
        }
        $whole = (int) round($seconds);

        return $whole < 60 ? "{$whole}s" : sprintf('%dm %02ds', intdiv($whole, 60), $whole % 60);
    }
}
