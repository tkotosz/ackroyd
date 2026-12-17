<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Core\Mesh\MeshError;
use Ackroyd\Core\Mesh\SourceCall;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * What failed, as a table: the failed calls to the sources counted by call and status (how long
 * they took, how many 5xx had no `x-platform-server`, i.e. no answer from the origin, when the
 * first and last were, the first one's RayID and `x-request-id`); with `--requests` one row per
 * failed call of each failed request instead. Notes: how many requests and statuses, the errors
 * and the failed requests' operations, most frequent first. Headers and query variables are
 * left out: they may hold credentials and personal data.
 */
final readonly class ShowSummary
{
    public const array CALL_COLUMNS = [
        'count', 'call', 'status', 'seconds', 'no origin', 'first', 'last', 'ray', 'x-request-id',
    ];
    public const array REQUEST_COLUMNS = [
        'time', 'ray', 'operation', 'status', 'call', 'call status', 'ms', 'x-request-id', 'x-platform-server',
        'error', 'fastly node', 'fastly xid',
    ];
    /** the call column of a request that failed with no failed call (its own status, an error) */
    public const string NO_CALL = '(no failed call)';
    private const int MOST = 10;

    public function __invoke(LogsRead $read): Outcome
    {
        $summary = $read->summary;
        $asked = $read->found->asked;
        $failed = $summary->failed;
        usort($failed, static fn (FailedRequest $a, FailedRequest $b): int => $a->timeMs <=> $b->timeMs);
        $table = $asked->input->requests ? self::requests($failed) : self::calls($failed);
        $outcome = Outcome::table($table)->with(Tone::Note, ...self::notes($read, $failed));

        return $summary->unreadable === 0 ? $outcome : $outcome->with(
            Tone::Warning,
            "$summary->unreadable requests' logs could not be read as the mesh writes them: "
            . 'what they say may be missing here.',
        );
    }

    /** @param list<FailedRequest> $failed */
    private static function calls(array $failed): Table
    {
        $groups = [];
        foreach ($failed as $request) {
            $calls = $request->calls === [] ? [null] : $request->calls;
            foreach ($calls as $call) {
                $status = $call === null ? $request->status : $call->status;
                $name = $call === null ? self::NO_CALL : $call->name();
                $key = "$name $status";
                $group = $groups[$key] ?? [
                    'count' => 0, 'call' => $name, 'status' => $status, 'min' => null, 'max' => null,
                    'no origin' => null, 'first' => $request->time(), 'last' => '', 'ray' => $request->rayId,
                    'x-request-id' => $call?->requestId,
                ];
                ++$group['count'];
                $group['last'] = $request->time();
                if ($call?->milliseconds !== null) {
                    $group['min'] = min($group['min'] ?? $call->milliseconds, $call->milliseconds);
                    $group['max'] = max($group['max'] ?? $call->milliseconds, $call->milliseconds);
                }
                if ($call !== null && ($call->status === null || $call->status >= 500)) {
                    $group['no origin'] = ($group['no origin'] ?? 0) + ($call->platformServer === null ? 1 : 0);
                }
                $groups[$key] = $group;
            }
        }
        usort($groups, static fn (array $a, array $b): int => [$b['count'], $a['call']] <=> [$a['count'], $b['call']]);

        return Table::of(array_map(static fn (array $group): array => [
            'count' => $group['count'],
            'call' => $group['call'],
            'status' => $group['status'],
            'seconds' => self::seconds($group['min'], $group['max']),
            'no origin' => $group['no origin'],
            'first' => $group['first'],
            'last' => $group['last'],
            'ray' => $group['ray'],
            'x-request-id' => $group['x-request-id'],
        ], $groups), self::CALL_COLUMNS);
    }

    /** @param list<FailedRequest> $failed */
    private static function requests(array $failed): Table
    {
        $rows = [];
        foreach ($failed as $request) {
            $messages = implode('; ', array_unique(array_map(
                static fn (MeshError $error): string => $error->message,
                $request->errors,
            )));
            $fastly = array_values(array_filter(
                $request->errors,
                static fn (MeshError $error): bool => $error->fastlyXid !== null,
            ))[0] ?? null;
            foreach ($request->calls === [] ? [null] : $request->calls as $call) {
                $rows[] = [
                    'time' => $request->time(),
                    'ray' => $request->rayId,
                    'operation' => $request->operation,
                    'status' => $request->status,
                    'call' => $call?->name() ?? self::NO_CALL,
                    'call status' => $call?->status,
                    'ms' => $call?->milliseconds,
                    'x-request-id' => $call?->requestId,
                    'x-platform-server' => $call?->platformServer,
                    'error' => $messages === '' ? null : $messages,
                    'fastly node' => $fastly?->fastlyNode,
                    'fastly xid' => $fastly?->fastlyXid,
                ];
            }
        }

        return Table::of($rows, self::REQUEST_COLUMNS);
    }

    /**
     * @param list<FailedRequest> $failed
     * @return list<string>
     */
    #[NoThrow]
    private static function notes(LogsRead $read, array $failed): array
    {
        $summary = $read->summary;
        $asked = $read->found->asked;
        $pieces = count($asked->windows);
        $notes = [sprintf(
            '%s, %s to %s UTC%s: %s.',
            ucfirst($read->found->accessed->mesh->label()),
            $asked->from->format('Y-m-d H:i:s'),
            $asked->to->format('Y-m-d H:i:s'),
            $pieces === 1 ? '' : " (read in $pieces pieces of 30 minutes at most)",
            match (true) {
                $summary->requests === 0 => 'no requests logged',
                default => self::count($summary->requests, 'request') . ', ' . count($failed) . ' failed',
            },
        )];
        if ($summary->statuses !== []) {
            $notes[] = 'Statuses: ' . self::most($summary->statuses) . '.';
        }
        $errors = [];
        $operations = [];
        foreach ($failed as $request) {
            $messages = array_map(static fn (MeshError $error): string => $error->message, $request->errors);
            foreach (array_unique($messages) as $message) {
                $errors[$message] = ($errors[$message] ?? 0) + 1;
            }
            $operation = $request->operation === '' ? '(not in the URL)' : $request->operation;
            $operations[$operation] = ($operations[$operation] ?? 0) + 1;
        }
        if ($errors !== []) {
            $notes[] = 'Errors: ' . self::most($errors) . '.';
        }
        if ($operations !== []) {
            $notes[] = 'Operations of the failed requests: ' . self::most($operations) . '.';
        }
        if ($failed !== [] && !$asked->input->requests) {
            $notes[] = 'One row per failed call of each request: --requests (with --format csv for a ticket); '
                . 'one request: mesh:logs:request <ray>.';
        }
        $notes[] = 'The mesh\'s logs are sampled: a request missing from them proves nothing.';

        return $notes;
    }

    /** @param array<array-key, int> $counts `500 ×16, 200 ×9`: the most frequent first, the first ten */
    #[NoThrow]
    private static function most(array $counts): string
    {
        arsort($counts);
        $said = [];
        foreach (array_slice($counts, 0, self::MOST, true) as $what => $count) {
            $said[] = "$what ×$count";
        }

        return implode(', ', $said) . (count($counts) > self::MOST ? ', …' : '');
    }

    private static function seconds(?int $min, ?int $max): ?string
    {
        if ($min === null || $max === null) {
            return null;
        }
        $from = sprintf('%.1f', $min / 1000);
        $to = sprintf('%.1f', $max / 1000);

        return $from === $to ? $from : "{$from}–{$to}";
    }

    #[NoThrow]
    private static function count(int $count, string $what): string
    {
        return $count === 1 ? "1 $what" : "$count {$what}s";
    }
}
