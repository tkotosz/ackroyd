<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Turnout\Console\Table;

/**
 * The nodes' entries merged by their time (an entry's lines kept together, the nodes' and logs'
 * order kept for the same time), the last `--lines` of them as lines, each prefixed with its node
 * when more than one was read and its log when more than one was; or, with `--count`, how many
 * matched a day, every node together (a column per log when more than one was read). How many
 * matched, and the nodes without a log, said beside them.
 */
final readonly class MergeByTime
{
    public function __invoke(NodeLogs $logs): MergedLog
    {
        $request = $logs->request;
        $entries = [];
        $matched = 0;
        $days = [];
        /** @var array<string, list<string>> $missing the nodes without each log */
        $missing = [];
        $nodes = [];
        foreach ($logs->nodes as $log) {
            $nodes[$log->node] = true;
            array_push($entries, ...$log->entries);
            $matched += $log->matched;
            foreach ($log->days as $day => $count) {
                $days[$day][$log->log] = ($days[$day][$log->log] ?? 0) + $count;
            }
            if ($log->missing !== null) {
                $missing[$log->log][] = $log->node;
            }
        }
        $read = count($nodes) === 1 ? 'one node' : count($nodes) . ' nodes';
        $filtered = $request->grep !== null || $request->level !== null || $request->since !== null;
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
            count($request->logs) > 1,
        );
        if ($request->count) {
            return self::counted($merged, $days, $matched, $read, $filtered);
        }
        usort($entries, static fn (LogEntry $a, LogEntry $b): int => $a->time <=> $b->time);
        $shown = array_slice($entries, -$request->lines);
        $lines = [];
        foreach ($shown as $entry) {
            foreach ($entry->lines as $line) {
                $lines[] = $merged->prefix($entry->node, $entry->log) . $line;
            }
        }
        $note = $matched === 0 ? $none : sprintf(
            '%s from %s: the last %d of %d entries%s.',
            $request->named(),
            $read,
            count($shown),
            $matched,
            $filtered ? ' that matched' : '',
        );

        return new MergedLog(
            $request,
            $lines,
            [$note],
            $warnings,
            $logs->targets,
            $merged->byNode,
            $merged->byLog,
        );
    }

    /**
     * The entries a day as a table, oldest day first (entries without a time last).
     *
     * @param array<string, array<string, int>> $days
     */
    private static function counted(
        MergedLog $merged,
        array $days,
        int $matched,
        string $read,
        bool $filtered,
    ): MergedLog {
        $request = $merged->request;
        uksort($days, static fn (string $a, string $b): int => [$a === '', $a] <=> [$b === '', $b]);
        $rows = [];
        foreach ($days as $day => $byLog) {
            $row = ['day' => $day === '' ? '(no time)' : $day];
            if ($merged->byLog) {
                foreach ($request->logs as $name) {
                    $row[$name] = $byLog[$name] ?? 0;
                }
            }
            $rows[] = $row + ['entries' => array_sum($byLog)];
        }
        $columns = ['day', ...($merged->byLog ? $request->logs : []), 'entries'];
        $note = $matched === 0 ? $merged->note : [sprintf(
            '%s on %s: %d %s%s, on %d %s.',
            $request->named(),
            $read,
            $matched,
            $matched === 1 ? 'entry' : 'entries',
            $filtered ? ' matched' : '',
            count($rows),
            count($rows) === 1 ? 'day' : 'days',
        )];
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
