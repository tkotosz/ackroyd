<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\EgressUnknown;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * The proxy as data (a row: its id, port, proxy address and egress IP), and how to use it and
 * close it, as notes; a failed egress check as a warning (the proxy is open anyway).
 */
final readonly class SayProxyOpened
{
    public function __invoke(ProxyEgress $checked): Outcome
    {
        $tunnel = $checked->proxy->tunnel;
        $proxy = "socks5h://127.0.0.1:$tunnel->localPort";
        $egress = $checked->egress;
        $notes = ["A SOCKS proxy on 127.0.0.1:$tunnel->localPort, through $tunnel->address."];
        if ($checked->proxy->reused) {
            $notes[] = "It was already open (since $tunnel->openedAt): used again.";
        }
        $notes[] = "Point a tool at it: export ALL_PROXY=$proxy NO_PROXY=localhost,127.0.0.1";
        $notes[] = '(curl, PHP, git and Python read ALL_PROXY; Node\'s fetch does not)';
        $notes[] = "Close it with: ackroyd cloud:tunnel:close $tunnel->id";
        $outcome = Outcome::table(Table::of([[
            'id' => $tunnel->id,
            'kind' => $tunnel->kind,
            'project' => $tunnel->target->project,
            'environment' => $tunnel->target->environment,
            'port' => $tunnel->localPort,
            'proxy' => $proxy,
            'egress' => is_string($egress) ? $egress : null,
        ]]))->with(Tone::Note, ...$notes);

        return $egress instanceof EgressUnknown
            ? $outcome->with(
                Tone::Warning,
                "The egress IP check ($egress->url) failed: $egress->reason. The proxy is open anyway.",
            )
            : $outcome;
    }
}
