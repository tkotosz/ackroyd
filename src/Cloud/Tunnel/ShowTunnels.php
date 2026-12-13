<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Ackroyd\Core\OpenTunnel;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/** The tunnels as a table (or CSV, or JSON), one row each. */
final readonly class ShowTunnels
{
    public const array COLUMNS = ['id', 'kind', 'project', 'environment', 'instance', 'port', 'alive', 'opened'];

    /** @param list<OpenTunnel> $tunnels */
    public function __invoke(array $tunnels): Outcome
    {
        $table = Table::of(array_map(static fn (OpenTunnel $open): array => [
            'id' => $open->tunnel->id,
            'kind' => $open->tunnel->kind,
            'project' => $open->tunnel->target->project,
            'environment' => $open->tunnel->target->environment,
            'instance' => $open->tunnel->target->instance,
            'port' => $open->tunnel->localPort,
            'alive' => $open->alive,
            'opened' => $open->tunnel->openedAt,
        ], $tunnels), self::COLUMNS);

        return $tunnels === []
            ? Outcome::table($table)->with(Tone::Note, 'No tunnels: cloud:proxy:open opens one.')
            : Outcome::table($table);
    }
}
