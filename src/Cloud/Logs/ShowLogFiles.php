<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * The logs as a table, the latest changed first: each log `cloud:logs` can read (one with a
 * current file), the nodes that have it, its size and last change (every node together), and its
 * rotated files: how many a node keeps at most, and the oldest one's last change, about as far
 * back as `--since` reaches.
 */
final readonly class ShowLogFiles
{
    public const array COLUMNS = ['log', 'nodes', 'size', 'changed', 'rotated', 'oldest'];

    public function __invoke(LogFiles $files): Outcome
    {
        $logs = [];
        foreach ($files->files as $file) {
            $log = $logs[$file->log] ?? [
                'log' => $file->log,
                'nodes' => [],
                'bytes' => 0,
                'changed' => 0,
                'rotated' => [],
                'oldest' => null,
            ];
            if ($file->rotated) {
                $log['rotated'][$file->node] = ($log['rotated'][$file->node] ?? 0) + 1;
                $log['oldest'] = min($log['oldest'] ?? $file->modified, $file->modified);
            } else {
                $log['nodes'][] = $file->node;
                $log['bytes'] += $file->bytes;
                $log['changed'] = max($log['changed'], $file->modified);
            }
            $logs[$file->log] = $log;
        }
        $rows = [];
        foreach ($logs as $log) {
            if ($log['nodes'] === []) {
                continue;
            }
            sort($log['nodes']);
            $rows[] = [
                'log' => $log['log'],
                'nodes' => implode(' ', $log['nodes']),
                'size' => self::size($log['bytes']),
                'changed' => gmdate('Y-m-d H:i', $log['changed']),
                'rotated' => $log['rotated'] === [] ? 0 : max($log['rotated']),
                'oldest' => $log['oldest'] === null ? null : gmdate('Y-m-d H:i', $log['oldest']),
                'at' => $log['changed'],
            ];
        }
        usort($rows, static fn (array $a, array $b): int => [$b['at'], $a['log']] <=> [$a['at'], $b['log']]);
        $rows = array_map(static function (array $row): array {
            unset($row['at']);

            return $row;
        }, $rows);
        $on = $files->nodes === 1 ? 'one node' : "$files->nodes nodes";

        return Outcome::table(Table::of($rows, self::COLUMNS))->with(
            Tone::Note,
            $rows === []
                ? "No log on $on."
                : count($rows) . ' ' . (count($rows) === 1 ? 'log' : 'logs')
                    . " on $on, the latest changed first; cloud:logs <log> reads one.",
            'size and changed: every node together; rotated: the older files a node keeps; oldest: the oldest '
            . 'one\'s last change, about as far back as --since reaches.',
        );
    }

    /** A size as a person reads it: 512 B, 3.0 KB, 1.5 MB, 2.1 GB. */
    #[NoThrow]
    private static function size(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $bytes;
        $unit = 0;
        while ($size >= 1024 && $unit < 3) {
            $size /= 1024;
            ++$unit;
        }

        return $unit === 0 ? "$bytes B" : sprintf('%.1f %s', $size, $units[$unit]);
    }
}
