<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\Tunnel;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/** The proxy as data (a row: its id and port), and how to use it and close it, as notes. */
final readonly class SayProxyOpened
{
    public function __invoke(Tunnel $tunnel): Outcome
    {
        return Outcome::table(Table::of([[
            'id' => $tunnel->id,
            'kind' => $tunnel->kind,
            'project' => $tunnel->target->project,
            'environment' => $tunnel->target->environment,
            'port' => $tunnel->localPort,
        ]]))->with(
            Tone::Note,
            "A SOCKS proxy on 127.0.0.1:$tunnel->localPort, through $tunnel->address.",
            "curl --socks5-hostname 127.0.0.1:$tunnel->localPort https://example.com/",
            "Close it with: ackroyd cloud:tunnel:close $tunnel->id",
        );
    }
}
