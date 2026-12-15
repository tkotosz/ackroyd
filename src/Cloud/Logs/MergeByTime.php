<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

/**
 * The nodes' entries merged by their time (an entry's lines kept together, the nodes' order kept
 * for the same time), the last `--lines` of them as lines, each prefixed with its node when more
 * than one was read; how many matched, and the nodes without the file, said beside them.
 */
final readonly class MergeByTime
{
    public function __invoke(NodeLogs $logs): MergedLog
    {
        $request = $logs->request;
        $entries = [];
        $matched = 0;
        $missing = [];
        foreach ($logs->nodes as $node) {
            array_push($entries, ...$node->entries);
            $matched += $node->matched;
            if ($node->missing !== null) {
                $missing[] = $node->node;
            }
        }
        usort($entries, static fn (LogEntry $a, LogEntry $b): int => $a->time <=> $b->time);
        $shown = array_slice($entries, -$request->lines);
        $prefixed = count($logs->nodes) > 1;
        $lines = [];
        foreach ($shown as $entry) {
            foreach ($entry->lines as $line) {
                $lines[] = $prefixed ? "$entry->node| $line" : $line;
            }
        }
        $read = count($logs->nodes) === 1 ? 'one node' : count($logs->nodes) . ' nodes';
        $filtered = $request->grep !== null || $request->level !== null || $request->since !== null;
        $note = $matched === 0
            ? "No entry of $request->log" . ($filtered ? ' matched' : '') . ", on $read."
            : sprintf(
                '%s from %s: the last %d of %d entries%s.',
                $request->log,
                $read,
                count($shown),
                $matched,
                $filtered ? ' that matched' : '',
            );
        $warning = match (count($missing)) {
            0 => null,
            1 => "Node $missing[0] has no $request->log.",
            default => 'Nodes ' . implode(', ', $missing) . " have no $request->log.",
        };

        return new MergedLog($request, $lines, $note, $warning, $logs->targets, $prefixed);
    }
}
