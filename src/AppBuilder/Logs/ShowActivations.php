<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\AdobeIo\Activation;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

use function Safe\preg_match;

/**
 * The activations as a table, newest first: when, which action, how it ended, how long it took,
 * its id and a failed one's error. With `--logs` (or `--grep`) their log lines instead, oldest
 * first, each line led by the action and the activation's id; an entry of several lines (a stack
 * trace) split, each line led too (`--grep`: only the entries matching, whole, a failed one's
 * error counting as one). Notes: the workspace, the time, how many, what next.
 */
final readonly class ShowActivations
{
    public const array COLUMNS = ['time', 'action', 'status', 'ms', 'activation', 'error'];

    public function __invoke(ActivationsRead $read): Outcome
    {
        $found = $read->found;
        $asked = $found->target->asked;
        if (!$asked->logs()) {
            return Outcome::table(Table::of(array_map(static fn (Activation $activation): array => [
                'time' => $activation->time(),
                'action' => $activation->action,
                'status' => $activation->status(),
                'ms' => $activation->durationMs,
                'activation' => $activation->id,
                'error' => $read->errors[$activation->id] ?? null,
            ], $found->activations), self::COLUMNS))->with(Tone::Note, ...self::notes($found, null));
        }
        $lines = [];
        $matching = 0;
        foreach (array_reverse($found->activations) as $activation) {
            $entries = $read->logs[$activation->id] ?? [];
            if ($activation->failed()) {
                $error = $read->errors[$activation->id] ?? null;
                $entries[] = "{$activation->time()} {$activation->status()}" . ($error === null ? '' : ": $error");
            }
            if ($asked->pattern !== null) {
                $pattern = $asked->pattern;
                $entries = array_filter(
                    $entries,
                    static fn (string $entry): bool => preg_match($pattern, $entry) === 1,
                );
            } elseif ($entries === []) {
                $entries = ["{$activation->time()} (no log lines)"];
            }
            $matching += $entries === [] ? 0 : 1;
            foreach ($entries as $entry) {
                foreach (explode("\n", rtrim($entry)) as $line) {
                    $lines[] = "$activation->action $activation->id $line";
                }
            }
        }

        return Outcome::text(...$lines)
            ->with(Tone::Note, ...self::notes($found, $asked->pattern === null ? null : $matching));
    }

    /**
     * @param int|null $matching with `--grep`: how many activations had lines matching
     * @return list<string>
     */
    #[NoThrow]
    private static function notes(ActivationsFound $found, ?int $matching): array
    {
        $target = $found->target;
        $asked = $target->asked;
        $count = count($found->activations);
        $what = ($asked->input->errors ? 'failed activation' : 'activation') . ($count === 1 ? '' : 's');
        $notes = [sprintf(
            '%s%s%s: %s.',
            ucfirst($target->namespace->label()),
            $target->action === null ? '' : ", action $target->action",
            self::time($asked),
            match (true) {
                $count === 0 => "no {$what}",
                $found->more => "the latest $count {$what} (there are more)",
                default => "$count $what",
            } . ($matching === null ? '' : ", $matching with lines matching"),
        )];
        if ($found->scanStopped) {
            $notes[] = "Only the latest $found->scanned activations were looked through for failed ones: "
                . 'name a time (--since, --until) or an action to look further back.';
        }
        if ($found->more) {
            $notes[] = 'More: --limit (at most ' . CheckActivationOptions::MOST . '), or a time (--since, --until).';
        }
        if ($count > 0 && !$asked->logs()) {
            $notes[] = 'Their log lines: --logs (only the lines matching a regex: --grep <regex>).';
        }
        $notes[] = 'I/O Runtime keeps activations and their logs for a few days only.';

        return $notes;
    }

    #[NoThrow]
    private static function time(ActivationsAsked $asked): string
    {
        $since = $asked->sinceMs === null ? null : gmdate('Y-m-d H:i:s', intdiv($asked->sinceMs, 1000));
        $until = $asked->untilMs === null ? null : gmdate('Y-m-d H:i:s', intdiv($asked->untilMs, 1000));

        return match (true) {
            $since !== null && $until !== null => ", $since to $until UTC",
            $since !== null => ", since $since UTC",
            $until !== null => ", up to $until UTC",
            default => '',
        };
    }
}
