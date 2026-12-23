<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;

/**
 * A deploy's log, its last `--lines` (where a failure is said), and beside it what the deploy
 * was: its type, how it ended (and why it failed), when (UTC), what it was said to be, and the
 * commits it went from and to.
 */
final readonly class ShowDeployLog
{
    public function __invoke(DeployLog $found): Outcome
    {
        $property = static fn (string $name): string => $found->properties[$name] ?? '';
        $state = $property('state');
        $ended = $state === 'complete' ? $property('result') : $state;
        $reason = $property('failure_reason');
        $started = Deploy::time($property('created_at'));
        $finished = Deploy::time($property('completed_at'));
        $notes = [
            "Deploy $found->id: " . Deploy::type($property('type')) . ", $ended"
            . ($reason === '' ? '' : " ($reason)") . ', '
            . ($finished === '' ? "started $started UTC." : "$started to $finished UTC."),
        ];
        // `text` is `description` without its markup (`<user data-id="…">Name</user>`)
        $description = str_replace("\n", ' ', $property('text'));
        if ($description !== '') {
            $notes[] = $description;
        }
        $old = self::commit($property('parameters'), 'old_commit');
        $new = self::commit($property('parameters'), 'new_commit');
        if ($new !== null) {
            $notes[] = $old === null || $old === $new ? "Commit $new." : "Commits $old to $new.";
        }
        $lines = $found->log === '' ? [] : explode("\n", rtrim($found->log, "\n"));
        $shown = array_slice($lines, -$found->lines);
        $count = count($lines);
        $notes[] = match (true) {
            $lines === [] => 'Its log is empty.',
            count($shown) === $count => "Its log, $count " . ($count === 1 ? 'line.' : 'lines.'),
            default => 'The last ' . count($shown) . " of its $count log lines; --lines shows more.",
        };

        return Outcome::text(...$shown)->with(Tone::Note, ...$notes);
    }

    /** A commit the deploy's parameters name (`new_commit: <sha>`), shortened as Git shows it. */
    #[NoThrow]
    private static function commit(string $parameters, string $name): ?string
    {
        foreach (explode("\n", $parameters) as $line) {
            if (str_starts_with($line, "$name: ")) {
                $sha = substr($line, strlen("$name: "));

                return $sha === '' || $sha === 'null' ? null : substr($sha, 0, 7);
            }
        }

        return null;
    }
}
