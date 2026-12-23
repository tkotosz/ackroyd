<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Turnout\Console\Table;

/**
 * The nodes' entries merged by their time (an entry's lines kept together, the nodes' and logs'
 * order kept for the same time; one several logs of a node have, shown once), the last `--lines`
 * of them as lines, each prefixed with its node when more than one was read and its log (or logs)
 * when more than one was (or every Magento log); or, with `--count`, how many matched a day (an
 * hour, a minute: `--per`), every node together (a column per log when more than one was read:
 * with every Magento log, each that had a match). How many matched, and the nodes without a log,
 * said beside them.
 */
final readonly class MergeByTime
{
    public const string SHOWN_ONCE = 'An entry in several logs is shown once, prefixed with each; the number of '
        . 'entries counts each copy.';
    public const string COUNTED_IN_EACH = 'An entry in several logs (Magento writes one to debug and system alike) '
        . 'is counted in each.';

    public function __invoke(NodeLogs $logs): MergedLog
    {
        $request = $logs->request;
        $entries = [];
        $matched = 0;
        $periods = [];
        /** @var array<string, list<string>> $missing the nodes without each log */
        $missing = [];
        $nodes = [];
        foreach ($logs->nodes as $log) {
            $nodes[$log->node] = true;
            array_push($entries, ...$log->entries);
            $matched += $log->matched;
            foreach ($log->periods as $period => $count) {
                $periods[$period][$log->log] = ($periods[$period][$log->log] ?? 0) + $count;
            }
            if ($log->missing !== null) {
                $missing[$log->log][] = $log->node;
            }
        }
        $read = count($nodes) === 1 ? 'one node' : count($nodes) . ' nodes';
        $filtered = $request->grep !== null || $request->level !== null || $request->since !== null
            || $request->until !== null;
        $warnings = [];
        foreach ($request->logs as $name) {
            $without = $missing[$name] ?? [];
            if ($without === []) {
                continue;
            }
            $warnings[] = count($without) === count($nodes)
                ? "No node has $name."
                : (count($without) === 1 ? 'Node ' : 'Nodes ') . implode(', ', $without)
                    . (count($without) === 1 ? ' has' : ' have') . " no $name.";
        }
        $none = 'No entry of ' . $request->named() . ($filtered ? ' matched' : '') . ", on $read.";
        $merged = new MergedLog(
            $request,
            [],
            [$none],
            $warnings,
            $logs->targets,
            count($nodes) > 1,
            count($request->logs) !== 1,
        );
        if ($request->count) {
            return self::counted($merged, $periods, $matched, $read, $filtered);
        }
        $once = self::once($entries);
        usort($once, static fn (LogEntry $a, LogEntry $b): int => $a->time <=> $b->time);
        $shown = array_slice($once, -$request->lines);
        $lines = [];
        foreach ($shown as $entry) {
            foreach ($entry->lines as $line) {
                $lines[] = $merged->prefix($entry->node, $entry->log) . $line;
            }
        }
        $note = [$matched === 0 ? $none : sprintf(
            '%s from %s: the last %d of %d entries%s.',
            $request->named(),
            $read,
            count($shown),
            $matched,
            $filtered ? ' that matched' : '',
        )];
        if (count($once) < count($entries)) {
            $note[] = self::SHOWN_ONCE;
        }

        return new MergedLog(
            $request,
            $lines,
            $note,
            $warnings,
            $logs->targets,
            $merged->byNode,
            $merged->byLog,
        );
    }

    /**
     * The entries with one a node's logs share (Magento writes one to debug.log and system.log
     * alike) kept once, its log naming each (`debug,system`), in the order they came; one a log has
     * twice stays twice: a log's n-th copy pairs with another's n-th.
     *
     * @param list<LogEntry> $entries
     * @return list<LogEntry>
     */
    private static function once(array $entries): array
    {
        /** @var array<string, non-empty-array<string, non-empty-list<LogEntry>>> $same each entry's copies, by log */
        $same = [];
        foreach ($entries as $entry) {
            $same[serialize([$entry->node, $entry->time, $entry->lines])][$entry->log][] = $entry;
        }
        $kept = [];
        foreach ($same as $byLog) {
            $first = $byLog[array_key_first($byLog)][0];
            $copies = max(array_map(count(...), $byLog));
            for ($nth = 0; $nth < $copies; $nth++) {
                $in = array_keys(array_filter($byLog, static fn (array $copies): bool => isset($copies[$nth])));
                $kept[] = new LogEntry($first->node, implode(',', $in), $first->time, $first->lines);
            }
        }

        return $kept;
    }

    /**
     * The entries a period (day, hour or minute) as a table, the oldest first (entries without a time
     * last); an hour shown as `2026-12-15 09:00`, a minute as `2026-12-15 09:05`.
     *
     * @param array<string, array<string, int>> $periods
     */
    private static function counted(
        MergedLog $merged,
        array $periods,
        int $matched,
        string $read,
        bool $filtered,
    ): MergedLog {
        $request = $merged->request;
        uksort($periods, static fn (string $a, string $b): int => [$a === '', $a] <=> [$b === '', $b]);
        $per = $request->per;
        $names = $request->logs;
        if ($names === []) {
            foreach ($periods as $byLog) {
                array_push($names, ...array_keys($byLog));
            }
            $names = array_unique($names);
            sort($names);
        }
        $rows = [];
        foreach ($periods as $period => $byLog) {
            $row = [$per => match (true) {
                $period === '' => '(no time)',
                $per === 'hour' => str_replace('T', ' ', $period) . ':00',
                default => str_replace('T', ' ', $period),
            }];
            if ($merged->byLog) {
                foreach ($names as $name) {
                    $row[$name] = $byLog[$name] ?? 0;
                }
            }
            $rows[] = $row + ['entries' => array_sum($byLog)];
        }
        $columns = [$per, ...($merged->byLog ? $names : []), 'entries'];
        $note = $matched === 0 ? $merged->note : [sprintf(
            '%s on %s: %d %s%s, on %d %s.',
            $request->named(),
            $read,
            $matched,
            $matched === 1 ? 'entry' : 'entries',
            $filtered ? ' matched' : '',
            count($rows),
            count($rows) === 1 ? $per : "{$per}s",
        )];
        if ($matched > 0 && $request->logs === []) {
            $note[] = self::COUNTED_IN_EACH;
        }
        if ($request->since === null) {
            $note[] = 'Only the current files were counted: --since (7d, 2026-12-01) reaches back into the '
                . 'rotated ones.';
        }

        return new MergedLog(
            $request,
            [],
            $note,
            $merged->warnings,
            $merged->targets,
            $merged->byNode,
            $merged->byLog,
            Table::of($rows, $columns),
        );
    }
}
